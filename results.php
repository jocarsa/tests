<?php
declare(strict_types=1);
require __DIR__ . "/config.php";
require_login();
$u = current_user();

$exam_id = isset($_GET["exam_id"]) ? (int)$_GET["exam_id"] : null;
$params = [];
$where = " WHERE e.user_id = ? ";
$params[] = $u["id"];

if ($exam_id) {
  $where .= " AND e.id = ? ";
  $params[] = $exam_id;
}

$sql = "SELECT s.*, e.title AS exam_title
        FROM submissions s
        JOIN exams e ON e.id = s.exam_id " . $where . " 
        ORDER BY s.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$subs = $stmt->fetchAll();

// Cargar lista de exámenes (para filtro)
$exams = $pdo->prepare("SELECT id, title FROM exams WHERE user_id = ? ORDER BY id DESC");
$exams->execute([$u["id"]]);
$exams = $exams->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>tests · Resultados</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="topbar">
  <div class="brand">tests</div>
  <nav>
    <a href="dashboard.php">Panel</a>
    <a href="courses.php">Cursos</a>
    <a href="exams.php">Exámenes</a>
    <a href="logout.php">Salir</a>
  </nav>
</header>

<main class="container">
  <h1>Resultados</h1>

  <form class="row" method="get">
    <label>Filtrar por examen
      <select name="exam_id" onchange="this.form.submit()">
        <option value="">— todos —</option>
        <?php foreach ($exams as $e): ?>
          <option value="<?php echo (int)$e['id']; ?>" <?php if ($exam_id == $e['id']) echo 'selected'; ?>>
            <?php echo h($e['title']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
  </form>

  <div class="card">
    <table class="table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Examen</th>
          <th>Estudiante</th>
          <th>Email</th>
          <th>Identificador</th>
          <th>Fecha</th>
          <th>Puntuación</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($subs as $s): ?>
          <tr>
            <td><?php echo (int)$s["id"]; ?></td>
            <td><?php echo h($s["exam_title"]); ?></td>
            <td><?php echo h($s["student_name"] . " " . $s["student_surnames"]); ?></td>
            <td><?php echo h($s["student_email"]); ?></td>
            <td><?php echo h($s["student_id"]); ?></td>
            <td><?php echo h($s["submitted_at"]); ?></td>
            <td><strong><?php echo h((string)$s["score"]); ?></strong></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($subs)): ?>
          <tr><td colspan="7" class="muted">Sin envíos todavía.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>
</body>
</html>
