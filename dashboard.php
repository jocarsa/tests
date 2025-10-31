<?php
declare(strict_types=1);
require __DIR__ . "/config.php";
require_login();

$u = current_user();

// Cargar cursos del docente
$stmt = $pdo->prepare("SELECT * FROM courses WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$u["id"]]);
$courses = $stmt->fetchAll();

// Cargar exámenes del docente
$stmt = $pdo->prepare("SELECT e.*, c.name AS course_name FROM exams e LEFT JOIN courses c ON c.id = e.course_id WHERE e.user_id = ? ORDER BY e.id DESC");
$stmt->execute([$u["id"]]);
$exams = $stmt->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>tests · Panel docente</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="topbar">
  <div class="brand">tests</div>
  <nav>
    <?php if ($u["is_admin"]): ?><a href="admin.php">Admin</a><?php endif; ?>
    <a href="courses.php">Cursos</a>
    <a href="exams.php">Exámenes</a>
    <a href="results.php">Resultados</a>
    <a href="logout.php">Salir</a>
  </nav>
</header>

<main class="container">
  <h1>Hola, <?php echo h($u["name"]); ?></h1>

  <section class="card">
    <h2>Tus cursos (<?php echo count($courses); ?>)</h2>
    <a class="btn small" href="courses.php">Gestionar cursos</a>
    <ul class="list">
      <?php foreach ($courses as $c): ?>
        <li><?php echo h($c["name"]); ?></li>
      <?php endforeach; ?>
      <?php if (empty($courses)): ?><li class="muted">Aún no hay cursos.</li><?php endif; ?>
    </ul>
  </section>

  <section class="card">
    <h2>Tus exámenes (<?php echo count($exams); ?>)</h2>
    <a class="btn small" href="exams.php">Gestionar exámenes</a>
    <table class="table">
      <thead><tr><th>Título</th><th>Curso</th><th>Abrir</th><th>Cerrar</th><th>URL pública</th><th>Acciones</th></tr></thead>
      <tbody>
        <?php foreach ($exams as $e): ?>
          <tr>
            <td><?php echo h($e["title"]); ?></td>
            <td><?php echo h($e["course_name"] ?? "—"); ?></td>
            <td><?php echo h($e["start_at"] ?? ""); ?></td>
            <td><?php echo h($e["end_at"] ?? ""); ?></td>
            <td><code><?php echo h((isset($_SERVER["REQUEST_SCHEME"]) ? $_SERVER["REQUEST_SCHEME"] : "http") . "://" . $_SERVER["HTTP_HOST"] . dirname($_SERVER["SCRIPT_NAME"]) . "/take.php?token=" . $e["token"]); ?></code></td>
            <td>
              <a class="btn small" href="questions.php?exam_id=<?php echo (int)$e["id"]; ?>">Preguntas</a>
              <a class="btn small" href="results.php?exam_id=<?php echo (int)$e["id"]; ?>">Ver resultados</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php if (empty($exams)): ?><p class="muted">Aún no hay exámenes.</p><?php endif; ?>
  </section>
</main>
</body>
</html>
