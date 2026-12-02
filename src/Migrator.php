<?php

declare(strict_types=1);

namespace Rent;

/** Applies database/migrations.php in order; records applied ids in schema_migrations. Idempotent. */
final class Migrator
{
    /** @return list<string> ids applied in this run */
    public static function run(): array
    {
        $pdo = Db::pdo();
        $driver = Db::driver();
        if (!in_array($driver, ['sqlite', 'mysql'], true)) {
            throw new \RuntimeException("Unsupported DB driver: $driver");
        }
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (id VARCHAR(100) PRIMARY KEY, applied_at VARCHAR(19) NOT NULL)');
        $done = $pdo->query('SELECT id FROM schema_migrations')->fetchAll(\PDO::FETCH_COLUMN);

        $applied = [];
        foreach (require APP_ROOT.'/database/migrations.php' as $id => $sql) {
            if (in_array($id, $done, true)) {
                continue;
            }
            // MySQL DDL auto-commits; a transaction still protects SQLite fully.
            $pdo->beginTransaction();
            try {
                foreach ($sql[$driver] as $statement) {
                    is_callable($statement) ? $statement($pdo) : $pdo->exec($statement);
                }
                $pdo->prepare('INSERT INTO schema_migrations (id, applied_at) VALUES (?, ?)')->execute([$id, Db::now()]);
                if ($pdo->inTransaction()) {
                    $pdo->commit();
                }
            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            $applied[] = $id;
        }

        return $applied;
    }
}
