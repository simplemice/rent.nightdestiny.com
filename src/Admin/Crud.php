<?php

declare(strict_types=1);

namespace Rent\Admin;

use PDO;
use Rent\Catalog;
use Rent\Db;

/** Generic create/read/update/delete for resources described in Resources. Prepared statements only. */
final class Crud
{
    private PDO $pdo;

    public function __construct(private array $res)
    {
        $this->pdo = Db::pdo();
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM '.$this->res['table'].' ORDER BY '.$this->res['order'])->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM '.$this->res['table'].' WHERE id = ?');
        $st->execute([$id]);

        return $st->fetch() ?: null;
    }

    /** Defaults for a new record. */
    public function blank(): array
    {
        $row = ['id' => null];
        foreach ($this->res['fields'] as $k => $f) {
            $row[$k] = $f['default'] ?? ($f['type'] === 'gallery' ? '[]' : '');
        }

        return $row;
    }

    /**
     * Validate + save. Returns [id, errors]. Uploaded files are processed only after validation passed.
     * @return array{0:?int, 1:array<string,string>, 2:array}
     */
    public function save(?int $id, array $in, array $files): array
    {
        $old = $id ? $this->find($id) : null;
        $data = [];
        $errors = [];
        foreach ($this->res['fields'] as $k => $f) {
            $raw = $in[$k] ?? null;
            if (is_array($raw)) {
                $raw = null;
            }
            $raw = $raw === null ? null : trim((string)$raw);
            switch ($f['type']) {
                case 'checkbox':
                    $data[$k] = !empty($in[$k]) ? 1 : 0;
                    break;
                case 'number':
                    if ($raw === null || $raw === '') {
                        if (!empty($f['required'])) {
                            $errors[$k] = 'Обязательное поле.';
                        }
                        $data[$k] = $f['default'] ?? null;
                        break;
                    }
                    $raw = str_replace(',', '.', $raw);
                    if (!is_numeric($raw)) {
                        $errors[$k] = 'Введите число.';
                        break;
                    }
                    $n = (float)$raw;
                    if (isset($f['min']) && $n < $f['min']) {
                        $errors[$k] = 'Минимум '.$f['min'].'.';
                    } elseif (isset($f['max']) && $n > $f['max']) {
                        $errors[$k] = 'Максимум '.$f['max'].'.';
                    }
                    $data[$k] = ($f['step'] ?? '1') === '1' ? (int)round($n) : $n;
                    break;
                case 'select':
                    if ($raw !== '' && $raw !== null && !isset($f['options'][$raw])) {
                        $errors[$k] = 'Выберите значение из списка.';
                    } elseif (!empty($f['required']) && ($raw === '' || $raw === null)) {
                        $errors[$k] = 'Обязательное поле.';
                    }
                    $data[$k] = (string)$raw;
                    break;
                case 'date':
                case 'datetime':
                    if ($raw === null || $raw === '') {
                        if (!empty($f['required'])) {
                            $errors[$k] = 'Укажите дату.';
                        }
                        $data[$k] = null;
                        break;
                    }
                    $fmt = $f['type'] === 'date' ? '!Y-m-d' : '!Y-m-d\TH:i';
                    $d = \DateTimeImmutable::createFromFormat($fmt, $raw);
                    if (!$d) {
                        $errors[$k] = 'Неверная дата.';
                        break;
                    }
                    $data[$k] = $d->format($f['type'] === 'date' ? 'Y-m-d' : 'Y-m-d H:i:s');
                    break;
                case 'slug':
                    $src = trim((string)($in[$f['from']] ?? ''));
                    $slug = Catalog::slugify($raw !== null && $raw !== '' ? $raw : $src);
                    if ($slug === '') {
                        $errors[$k] = 'Не удалось создать адрес — укажите латиницей.';
                    } elseif (preg_match('/^\d/', $slug)) {
                        $errors[$k] = 'Адрес не может начинаться с цифры.';
                    } else {
                        $st = $this->pdo->prepare('SELECT id FROM '.$this->res['table'].' WHERE '.$k.' = ? AND id <> ?');
                        $st->execute([$slug, $id ?? 0]);
                        if ($st->fetchColumn()) {
                            $errors[$k] = 'Такой адрес уже занят.';
                        }
                    }
                    $data[$k] = $slug;
                    break;
                case 'image':
                case 'gallery':
                    break;   // handled after validation
                default:
                    if (!empty($f['required']) && ($raw === null || $raw === '')) {
                        $errors[$k] = 'Обязательное поле.';
                    }
                    $data[$k] = mb_substr((string)$raw, 0, 500);
            }
        }
        // resource-specific rules
        if ($this->res['table'] === 'seasons' && empty($errors) && $data['end_date'] < $data['start_date']) {
            $errors['end_date'] = 'Конец раньше начала.';
        }
        if ($this->res['table'] === 'cars' && !$old && empty($files['image']['name'] ?? '')) {
            $errors['image'] = 'Загрузите фото автомобиля.';
        }
        if ($errors) {
            return [null, $errors, $data + ($old ?? [])];
        }

        // files (only after validation)
        foreach ($this->res['fields'] as $k => $f) {
            try {
                if ($f['type'] === 'image' && !empty($files[$k]['name'])) {
                    $data[$k] = ImageUpload::store($files[$k], (string)($data['slug'] ?? $this->res['table']));
                    if ($old && $old[$k] !== $data[$k]) {
                        ImageUpload::delete((string)$old[$k]);
                    }
                }
                if ($f['type'] === 'gallery') {
                    $list = $old ? (array)json_decode((string)$old[$k], true) : [];
                    $remove = array_map('strval', (array)($in[$k.'_remove'] ?? []));
                    foreach ($remove as $r) {
                        ImageUpload::delete($r);
                    }
                    $list = array_values(array_diff($list, $remove));
                    foreach (ImageUpload::normalizeMulti($files[$k] ?? []) as $file) {
                        $list[] = ImageUpload::store($file, (string)($data['slug'] ?? 'img'));
                    }
                    $data[$k] = json_encode($list);
                }
            } catch (\RuntimeException $e) {
                return [null, [$k => $e->getMessage()], $data + ($old ?? [])];
            }
        }

        $data['updated_at'] = Db::now();
        if ($old) {
            $sets = implode(', ', array_map(fn ($c) => "$c = ?", array_keys($data)));
            $this->pdo->prepare('UPDATE '.$this->res['table'].' SET '.$sets.' WHERE id = ?')->execute([...array_values($data), $id]);

            return [$id, [], $data];
        }
        $cols = array_keys($data);
        $this->pdo->prepare('INSERT INTO '.$this->res['table'].' ('.implode(', ', $cols).') VALUES ('.implode(', ', array_fill(0, count($cols), '?')).')')
            ->execute(array_values($data));

        return [(int)$this->pdo->lastInsertId(), [], $data];
    }

    /** @return ?string error message, null on success */
    public function delete(int $id): ?string
    {
        $row = $this->find($id);
        if (!$row) {
            return 'Запись не найдена.';
        }
        if ($this->res['table'] === 'regions' && (int)$this->pdo->query('SELECT COUNT(*) FROM regions WHERE active = 1')->fetchColumn() <= 1 && $row['active']) {
            return 'Нельзя удалить последний активный район.';
        }
        if ($this->res['table'] === 'cars' && (int)$this->pdo->query('SELECT COUNT(*) FROM cars')->fetchColumn() <= 1) {
            return 'Нельзя удалить последний автомобиль.';
        }
        $this->pdo->prepare('DELETE FROM '.$this->res['table'].' WHERE id = ?')->execute([$id]);
        foreach ($this->res['fields'] as $k => $f) {
            if ($f['type'] === 'image') {
                ImageUpload::delete((string)$row[$k]);
            } elseif ($f['type'] === 'gallery') {
                foreach ((array)json_decode((string)$row[$k], true) as $g) {
                    ImageUpload::delete((string)$g);
                }
            }
        }

        return null;
    }
}
