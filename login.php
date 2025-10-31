<?php
declare(strict_types=1);
require __DIR__ . "/config.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = trim($_POST["username"] ?? "");
  $password = $_POST["password"] ?? "";
  $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
  $stmt->execute([$username]);
  $user = $stmt->fetch();
  if ($user && password_verify($password, $user["password_hash"])) {
    $_SESSION["user"] = $user;
    header("Location: dashboard.php");
    exit;
  } else {
    $error = "Usuario o contraseña incorrectos.";
  }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>tests · Acceso profesores</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body class="auth">
  <form class="card" method="post">
    <h1>tests</h1>
    <p class="muted">Acceso de docentes</p>
    <?php if (!empty($error)): ?>
      <div class="alert"><?php echo h($error); ?></div>
    <?php endif; ?>
    <label>Usuario
      <input name="username" required>
    </label>
    <label>Contraseña
      <input type="password" name="password" required>
    </label>
    <button type="submit" class="btn">Entrar</button>
    <p class="muted small">¿Eres administrador? Crea docentes en <code>admin.php</code>.</p>
  </form>
</body>
</html>
