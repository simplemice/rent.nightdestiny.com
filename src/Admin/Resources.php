<?php

declare(strict_types=1);

namespace Rent\Admin;

use Rent\Catalog;

/**
 * Admin resources — the "universal" part of the admin panel. Each entry describes a table, its form fields and list
 * columns; the generic Crud engine + templates do the rest. To manage a new kind of data: add a migration and an entry here.
 *
 * Field types: text, textarea, number, select, checkbox, date, datetime, image, gallery, slug.
 * Options: label, required, min, max, step, options (select), help, default, list (show in table), width.
 */
final class Resources
{
    public const FUELS = ['Бензин A91' => 'Бензин A91 / Petrol A91', 'Бензин A95' => 'Бензин A95 / Petrol A95', 'Дизель' => 'Дизель / Diesel'];

    public static function all(): array
    {
        $cats = [];
        foreach (array_keys(Catalog::CATEGORIES) as $k) {
            $cats[$k] = __('cat1.'.$k);
        }

        return [
            'cars' => [
                'table' => 'cars',
                'title' => 'Автомобили',
                'item' => 'автомобиль',
                'order' => 'sort, id',
                'help' => 'Цена на сайте = базовая цена − скидка, × сезонный коэффициент (раздел «Сезоны»). Все цены — в батах (THB). Колонка «Сейчас» показывает цену за сутки, которую видят клиенты сегодня (฿ и справочно USD).',
                'fields' => [
                    'image' => ['label' => 'Фото', 'type' => 'image', 'list' => true, 'help' => 'JPG, PNG или WebP до 10 МБ. Лучше всего — авто на прозрачном или однотонном фоне.'],
                    'name' => ['label' => 'Название', 'type' => 'text', 'required' => true, 'list' => true, 'help' => 'Как на сайте, например «Toyota Fortuner».'],
                    'slug' => ['label' => 'Адрес страницы (slug)', 'type' => 'slug', 'from' => 'name', 'help' => 'Латиница, цифры и дефисы. Пусто = создать из названия. Менять после публикации не рекомендуется (меняется ссылка).'],
                    'category' => ['label' => 'Категория', 'type' => 'select', 'options' => $cats, 'required' => true, 'list' => true],
                    'premium' => ['label' => 'Премиум', 'type' => 'checkbox'],
                    'active' => ['label' => 'Показывать на сайте', 'type' => 'checkbox', 'default' => 1, 'list' => true],
                    'price' => ['label' => 'Базовая цена, ฿/сутки', 'type' => 'number', 'step' => '1', 'min' => 1, 'required' => true, 'list' => true, 'help' => 'В батах — это и есть цена на сайте. Цена в USD (вторая строка) считается автоматически по курсу. До скидки и сезонного коэффициента.'],
                    'discount' => ['label' => 'Скидка, %', 'type' => 'number', 'step' => '1', 'min' => 0, 'max' => 90, 'default' => 0, 'list' => true],
                    'deposit' => ['label' => 'Депозит, ฿', 'type' => 'number', 'step' => '1', 'min' => 0, 'default' => 0, 'list' => true],
                    'year' => ['label' => 'Год выпуска', 'type' => 'number', 'min' => 1990, 'max' => 2100],
                    'seats' => ['label' => 'Мест', 'type' => 'number', 'min' => 1, 'max' => 20],
                    'engine' => ['label' => 'Двигатель, л', 'type' => 'text', 'help' => 'Например 1.5'],
                    'fuel' => ['label' => 'Топливо', 'type' => 'select', 'options' => self::FUELS],
                    'consumption' => ['label' => 'Расход', 'type' => 'text', 'help' => 'Например 6л/100км'],
                    'ac' => ['label' => 'Кондиционер', 'type' => 'checkbox', 'default' => 1],
                    'multimedia' => ['label' => 'Мультимедиа', 'type' => 'text', 'help' => 'Например USB | AUX | Bluetooth'],
                    'rating' => ['label' => 'Рейтинг', 'type' => 'text', 'help' => 'Например 9/10'],
                    'available_from' => ['label' => 'Доступен с', 'type' => 'datetime', 'help' => 'Пусто = без ограничения.'],
                    'available_to' => ['label' => 'Доступен до', 'type' => 'datetime', 'help' => 'Пусто = без ограничения.'],
                    'gallery' => ['label' => 'Дополнительные фото', 'type' => 'gallery', 'help' => 'Можно выбрать несколько файлов. Отметьте фото, чтобы удалить.'],
                    'sort' => ['label' => 'Порядок', 'type' => 'number', 'step' => '1', 'default' => 100, 'list' => true, 'help' => 'Меньше = выше в списке.'],
                    'model' => ['label' => 'Модель (внутр.)', 'type' => 'text', 'help' => 'Необязательно, для себя.'],
                ],
            ],
            'regions' => [
                'table' => 'regions',
                'title' => 'Районы подачи',
                'item' => 'район',
                'order' => 'sort, id',
                'help' => 'Стоимость указывается за одну подачу или один возврат. Клиент платит подачу района получения + возврат района возврата.',
                'fields' => [
                    'name' => ['label' => 'Район', 'type' => 'text', 'required' => true, 'list' => true],
                    'price' => ['label' => 'Подача / возврат, ฿', 'type' => 'number', 'step' => '1', 'min' => 0, 'required' => true, 'list' => true],
                    'active' => ['label' => 'Доступен для выбора', 'type' => 'checkbox', 'default' => 1, 'list' => true],
                    'sort' => ['label' => 'Порядок в списке', 'type' => 'number', 'step' => '1', 'default' => 100, 'list' => true],
                ],
            ],
            'seasons' => [
                'table' => 'seasons',
                'title' => 'Сезоны и коэффициенты',
                'item' => 'сезон',
                'order' => 'start_date',
                'help' => 'Цена за сутки умножается на коэффициент сезона, в который попадает день. Дни без сезона считаются по коэффициенту 1 (базовая цена) — следите, чтобы таблица была заполнена на будущее.',
                'fields' => [
                    'start_date' => ['label' => 'С (включительно)', 'type' => 'date', 'required' => true, 'list' => true],
                    'end_date' => ['label' => 'По (включительно)', 'type' => 'date', 'required' => true, 'list' => true],
                    'ratio' => ['label' => 'Коэффициент', 'type' => 'number', 'step' => '0.01', 'min' => 0.1, 'max' => 20, 'required' => true, 'list' => true, 'help' => 'Например 3 = цена × 3.'],
                ],
            ],
        ];
    }

    public static function get(string $name): ?array
    {
        return self::all()[$name] ?? null;
    }

    /** Editable settings (key-value). */
    public static function settings(): array
    {
        return [
            'insurance' => ['label' => 'Расширенная страховка, % от стоимости аренды', 'type' => 'number', 'step' => '0.1', 'min' => 0, 'max' => 100],
            'baby_chair' => ['label' => 'Детское кресло, ฿ в сутки', 'type' => 'number', 'step' => '1', 'min' => 0],
            'sim' => ['label' => 'SIM-карта, ฿ за аренду', 'type' => 'number', 'step' => '1', 'min' => 0],
            'extra_hour' => ['label' => 'Доп. сутки, если возврат позже на N часов', 'type' => 'number', 'step' => '1', 'min' => 0, 'max' => 23],
            'min_rental_days' => ['label' => 'Минимальный срок аренды, суток', 'type' => 'number', 'step' => '1', 'min' => 1, 'max' => 60],
        ];
    }
}
