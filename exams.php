<?php
declare(strict_types=1);
require __DIR__ . "/config.php";
require_login();
$u = current_user();

// Cargar cursos
$courses = $pdo->prepare("SELECT id,name FROM courses WHERE user_id = ? ORDER BY name");
$courses->execute([$u["id"]]);
$courses = $courses->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (isset($_POST["create"])) {
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $course_id = !empty($_POST["course_id"]) ? (int)$_POST["course_id"] : null;
    $start_at = to_sql_datetime($_POST["start_at"] ?? null);
    $end_at = to_sql_datetime($_POST["end_at"] ?? null);
    if ($title) {
      $token = bin2hex(random_bytes(16));
      $pdo->prepare("INSERT INTO exams (user_id,course_id,title,description,start_at,end_at,token) VALUES (?,?,?,?,?,?,?)")
          ->execute([$u["id"], $course_id, $title, $description, $start_at, $end_at, $token]);
      $msg = "Examen creado.";
    }
  } elseif (isset($_POST["delete"])) {
    $id = (int)$_POST["id"];
    $pdo->prepare("DELETE FROM exams WHERE id = ? AND user_id = ?")->execute([$id, $u["id"]]);
    $msg = "Examen eliminado.";
  }
}

// Listar exámenes
$stmt = $pdo->prepare("SELECT e.*, c.name AS course_name FROM exams e LEFT JOIN courses c ON c.id = e.course_id WHERE e.user_id = ? ORDER BY e.id DESC");
$stmt->execute([$u["id"]]);
$exams = $stmt->fetchAll();

function make_public_url($token) {
  $scheme = isset($_SERVER["REQUEST_SCHEME"]) ? $_SERVER["REQUEST_SCHEME"] : "http";
  return $scheme . "://" . $_SERVER["HTTP_HOST"] . dirname($_SERVER["SCRIPT_NAME"]) . "/take.php?token=" . $token;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>tests · Exámenes</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="topbar">
  <div class="brand">tests</div>
  <nav>
    <a href="dashboard.php">Panel</a>
    <a href="courses.php">Cursos</a>
    <a href="results.php">Resultados</a>
    <a href="logout.php">Salir</a>
  </nav>
</header>

<main class="container">
  <h1>Exámenes</h1>
  <?php if (!empty($msg)): ?><div class="ok"><?php echo h($msg); ?></div><?php endif; ?>

  <section class="card">
    <h2>Crear examen</h2>
    <form method="post" class="grid2">
      <label>Título
        <input name="title" required>
      </label>
      <label>Curso
        <select name="course_id">
          <option value="">— sin curso —</option>
          <?php foreach ($courses as $c): ?>
            <option value="<?php echo (int)$c["id"]; ?>"><?php echo h($c["name"]); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="col-2">Descripción
        <textarea name="description"></textarea>
      </label>
      <label>Abrir (fecha y hora)
        <input type="datetime-local" name="start_at">
      </label>
      <label>Cerrar (fecha y hora)
        <input type="datetime-local" name="end_at">
      </label>
      <button class="btn col-2" name="create">Crear</button>
    </form>
  </section>

  <section class="card">
    <h2>Listado</h2>
    <table class="table">
      <thead><tr><th>Título</th><th>Curso</th><th>Abrir</th><th>Cerrar</th><th>URL pública</th><th>Acciones</th></tr></thead>
      <tbody>
        <?php foreach ($exams as $e): ?>
          <tr>
            <td><?php echo h($e["title"]); ?></td>
            <td><?php echo h($e["course_name"] ?? "—"); ?></td>
            <td><?php echo h($e["start_at"] ?? ""); ?></td>
            <td><?php echo h($e["end_at"] ?? ""); ?></td>
            <td><a href="<?php echo h(make_public_url($e["token"])); ?>" target="_blank">Abrir</a></td>
            <td>
              <a class="btn small" href="questions.php?exam_id=<?php echo (int)$e["id"]; ?>">Preguntas</a>
              <a class="btn small" href="results.php?exam_id=<?php echo (int)$e["id"]; ?>">Resultados</a>
              <form method="post" style="display:inline" onsubmit="return confirm('¿Eliminar examen?');">
                <input type="hidden" name="id" value="<?php echo (int)$e["id"]; ?>">
                <button class="btn danger small" name="delete">Eliminar</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</main>
</body>
</html>
