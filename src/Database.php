<?php
/**
 * Conexión a la base de datos con PDO.
 * Soporta MySQL y SQLite (modo demo sin instalar nada).
 */

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(array $config): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        if ($config['db_driver'] === 'mysql') {
            $m = $config['mysql'];
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $m['host'], $m['port'], $m['dbname'], $m['charset']);
            self::$pdo = new PDO($dsn, $m['user'], $m['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } else {
            // Modo demo: SQLite en un archivo local. Se crea e inicializa solo.
            $path = $config['sqlite_path'];
            $isNew = !file_exists($path);
            if ($isNew) {
                if (!is_dir(dirname($path))) {
                    mkdir(dirname($path), 0775, true);
                }
            }
            self::$pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
            if ($isNew) {
                self::$pdo->exec(file_get_contents(__DIR__ . '/../sql/schema.sqlite.sql'));
                self::$pdo->exec(file_get_contents(__DIR__ . '/../sql/seed.sqlite.sql'));
            }
        }

        return self::$pdo;
    }
}
