<?php
class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo) return self::$pdo;
        $opts = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);
            if (!self::$pdo->query("SHOW TABLES LIKE 'usuarios'")->fetchColumn()) {   // base vacía (p. ej. creada desde el panel del hosting)
                require_once BASE_PATH . '/core/Installer.php';
                Installer::poblar(self::$pdo);
            }
        } catch (PDOException $e) {
            if ((int)$e->getCode() === 1049) {          // la base no existe: se crea automáticamente
                require_once BASE_PATH . '/core/Installer.php';
                Installer::run();
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $opts);
            } else {
                die('<h3 style="font-family:sans-serif">No se pudo conectar a MySQL</h3><p style="font-family:sans-serif">'
                    . htmlspecialchars($e->getMessage()) . '<br>Verifica que Laragon tenga MySQL iniciado.</p>');
            }
        }
        self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        return self::$pdo;
    }

    public static function all(string $sql, array $p = []): array { $s = self::pdo()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
    public static function one(string $sql, array $p = []): ?array { $s = self::pdo()->prepare($sql); $s->execute($p); $r = $s->fetch(); return $r ?: null; }
    public static function val(string $sql, array $p = []) { $s = self::pdo()->prepare($sql); $s->execute($p); $v = $s->fetchColumn(); return $v === false ? null : $v; }
    public static function run(string $sql, array $p = []): int { $s = self::pdo()->prepare($sql); $s->execute($p); return $s->rowCount(); }
    public static function insertId(): int { return (int)self::pdo()->lastInsertId(); }
}
