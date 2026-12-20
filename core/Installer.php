<?php
/** Crea la base de datos, las tablas y los datos iniciales la primera vez. */
class Installer
{
    public static function run(): void
    {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo->exec('USE `' . DB_NAME . '`');
        self::poblar($pdo);
    }

    /** Crea tablas y datos iniciales en una base de datos vacía (útil en hosting, donde la BD se crea desde el panel). */
    public static function poblar(PDO $pdo): void
    {
        self::importSchema($pdo);
        require_once BASE_PATH . '/database/Seeder.php';
        Seeder::base($pdo);
        Seeder::demo($pdo);
    }

    public static function importSchema(PDO $pdo): void
    {
        $sql = file_get_contents(BASE_PATH . '/database/schema.sql');
        foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
            $stmt = trim($stmt);
            if ($stmt !== '' && !str_starts_with($stmt, '--')) $pdo->exec($stmt);
        }
    }
}
