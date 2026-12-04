<?php
class Database {
  private static ?PDO $pdo = null;

  public static function pdo(): PDO {
    if (self::$pdo) return self::$pdo;
    $c = config('db');
    try {
      self::$pdo = new PDO(
        "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset={$c['charset']}",
        $c['user'], $c['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
      );
    } catch (PDOException $e) {
      http_response_code(500);
      die('<p style="font-family:sans-serif;padding:24px"><b>Connexion à la base impossible.</b><br>Avez-vous démarré MySQL et importé <code>database/schema.sql</code> ?<br>Vérifiez aussi <code>app/config/config.php</code>.<br><small>' . h($e->getMessage()) . '</small></p>');
    }
    return self::$pdo;
  }
}
