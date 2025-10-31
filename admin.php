<?php
declare(strict_types=1);
require __DIR__ . "/config.php";
require_admin();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $name = trim($_POST["name"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $username = trim($_POST["username"] ?? "");
  $password = $_POST["password"] ?? "";
  $is_admin = isset($_POST["is_admin"]) ? 1 : 0;
  if ($name && $email && $username && $password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
      $pdo->prepare("INSERT INTO users (name,email,username,password_hash,is_admin) VALUES (?,?,?,?,?)")
          ->execute([$name,$email,$username,$hash,$is_admin]);
      $msg = "Usuario creado correctamente.";
    } catch (PDOException $e) {
      $error = "No se pudo crear: " . h($e->getMessage());
    }
  } else { $error = "Todos los campos son obligatorios."; }
}

$users = $pdo->query("SELECT id,name,email,username,is_admin FROM users ORDER BY id DESC")->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>tests · Administración</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="topbar">
  <div class="brand">tests</div>
  <nav>
    <a href="dashboard.php">Panel docente</a>
    <a href="logout.php">Salir</a>
  </nav>
</header>

<main class="container">
  <h1>Administración · Usuarios docentes</h1>
  <?php if (!empty($msg)): ?><div class="ok"><?php echo h($msg); ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="alert"><?php echo h($error); ?></div><?php endif; ?>

  <section class="grid2">
    <form class="card" method="post">
      <h2>Crear usuario</h2>
      <label>Nombre completo
        <input name="name" required>
      </label>
      <label>Email
        <input type="email" name="email" required>
      </label>
      <label>Usuario
        <input name="username" required>
      </label>
      <label>Contraseña
        <input type="password" name="password" required>
      </label>
      <label class="row">
        <input type="checkbox" name="is_admin"> Dar permisos de administrador
      </label>
      <button class="btn" type="submit">Crear</button>
    </form>

    <div class="card">
      <h2>Listado</h2>
      <table class="table">
        <thead><tr><th>ID</th><th>Nombre</th><th>Email</th><th>Usuario</th><th>Rol</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?php echo (int)$u["id"]; ?></td>
              <td><?php echo h($u["name"]); ?></td>
              <td><?php echo h($u["email"]); ?></td>
              <td><?php echo h($u["username"]); ?></td>
              <td><?php echo $u["is_admin"] ? "Admin" : "Docente"; ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>
</body>
</html>
