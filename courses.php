<?php
declare(strict_types=1);
require __DIR__ . "/config.php";
require_login();
$u = current_user();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (isset($_POST["create"])) {
    $name = trim($_POST["name"] ?? "");
    if ($name) {
      $pdo->prepare("INSERT INTO courses (user_id,name) VALUES (?,?)")->execute([$u["id"], $name]);
      $msg = "Curso creado.";
    }
  } elseif (isset($_POST["delete"])) {
    $id = (int)$_POST["id"];
    $pdo->prepare("DELETE FROM courses WHERE id = ? AND user_id = ?")->execute([$id, $u["id"]]);
    $msg = "Curso eliminado.";
  }
}

$stmt = $pdo->prepare("SELECT * FROM courses WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$u["id"]]);
$courses = $stmt->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>tests · Cursos</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="topbar">
  <div class="brand">tests</div>
  <nav>
    <a href="dashboard.php">Panel</a>
    <a href="exams.php">Exámenes</a>
    <a href="results.php">Resultados</a>
    <a href="logout.php">Salir</a>
  </nav>
</header>

<main class="container">
  <h1>Cursos</h1>
  <?php if (!empty($msg)): ?><div class="ok"><?php echo h($msg); ?></div><?php endif; ?>
  <section class="grid2">
    <form class="card" method="post">
      <h2>Nuevo curso</h2>
      <label>Nombre del curso
        <input name="name" required>
      </label>
      <button class="btn" type="submit" name="create">Crear</button>
    </form>

    <div class="card">
      <h2>Listado</h2>
      <table class="table">
        <thead><tr><th>ID</th><th>Nombre</th><th>Acciones</th></tr></thead>
        <tbody>
          <?php foreach ($courses as $c): ?>
            <tr>
              <td><?php echo (int)$c["id"]; ?></td>
              <td><?php echo h($c["name"]); ?></td>
              <td>
                <form method="post" onsubmit="return confirm('¿Eliminar curso?');" style="display:inline">
                  <input type="hidden" name="id" value="<?php echo (int)$c["id"]; ?>">
                  <button class="btn danger small" name="delete">Eliminar</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>
</body>
</html>
