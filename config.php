<?php
// config.php – configuración básica y conexión SQLite + sesión
declare(strict_types=1);
session_start();

// Ruta de la base de datos (en producción, mover fuera del webroot si es posible)
$dbPath = __DIR__ . "/database.sqlite";

try {
  $pdo = new PDO("sqlite:" . $dbPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (PDOException $e) {
  die("Error de conexión: " . htmlspecialchars($e->getMessage()));
}

function is_logged(): bool {
  return isset($_SESSION["user"]);
}
function current_user() {
  return $_SESSION["user"] ?? null;
}
function require_login() {
  if (!is_logged()) { header("Location: login.php"); exit; }
}
function require_admin() {
  require_login();
  if (!(current_user()["is_admin"] ?? 0)) {
    http_response_code(403);
    echo "Prohibido: necesitas rol de administrador.";
    exit;
  }
}
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8"); }

// Helper para convertir fecha local (YYYY-MM-DDTHH:MM) a string ISO compatible SQLite
function to_sql_datetime(?string $local): ?string {
  if (!$local) return null;
  $ts = strtotime($local);
  if ($ts === false) return null;
  return date("Y-m-d H:i:s", $ts);
}

// Helper para verificar ventana de fechas
function is_exam_open(array $exam): bool {
  $now = new DateTime("now");
  if (!empty($exam["start_at"])) {
    $start = new DateTime($exam["start_at"]);
    if ($now < $start) return false;
  }
  if (!empty($exam["end_at"])) {
    $end = new DateTime($exam["end_at"]);
    if ($now > $end) return false;
  }
  return true;
}
?>
