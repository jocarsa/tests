<?php
declare(strict_types=1);
require __DIR__ . "/config.php";
require_login();
$u = current_user();

$exam_id = (int)($_GET["exam_id"] ?? 0);
$exam = null;

// Cargar examen del docente
$stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ? AND user_id = ?");
$stmt->execute([$exam_id, $u["id"]]);
$exam = $stmt->fetch();
if (!$exam) { http_response_code(404); echo "Examen no encontrado."; exit; }

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (isset($_POST["add_q"])) {
    $qtext = trim($_POST["qtext"] ?? "");
    $pp = (float)($_POST["pp"] ?? 1);
    $pn = (float)($_POST["pn"] ?? 0);
    $answers = $_POST["answers"] ?? [];
    $correct = (int)($_POST["correct"] ?? -1);

    if ($qtext && count($answers) >= 2 && $correct >= 0 && $correct < count($answers)) {
      $pdo->beginTransaction();
      try {
        $pdo->prepare("INSERT INTO questions (exam_id,text,points_positive,points_negative) VALUES (?,?,?,?)")
            ->execute([$exam_id, $qtext, $pp, $pn]);
        $qid = (int)$pdo->lastInsertId();
        foreach ($answers as $i => $ans) {
          $ans = trim($ans);
          if ($ans === "") continue;
          $pdo->prepare("INSERT INTO answers (question_id,text,is_correct) VALUES (?,?,?)")
              ->execute([$qid, $ans, $i === $correct ? 1 : 0]);
        }
        $pdo->commit();
        $msg = "Pregunta añadida.";
      } catch (Throwable $e) {
        $pdo->rollBack();
        $error = "Error al añadir: " . h($e->getMessage());
      }
    } else {
      $error = "Rellena la pregunta, al menos 2 respuestas, y marca la correcta (respuesta única).";
    }
  } elseif (isset($_POST["delete_q"])) {
    $qid = (int)$_POST["qid"];
    $pdo->prepare("DELETE FROM questions WHERE id = ? AND exam_id = ?")->execute([$qid, $exam_id]);
    $msg = "Pregunta eliminada.";
  }
}

// Listar preguntas + respuestas
$questions = $pdo->prepare("SELECT * FROM questions WHERE exam_id = ? ORDER BY id");
$questions->execute([$exam_id]);
$questions = $questions->fetchAll();

$answers = [];
if ($questions) {
  $qids = implode(",", array_map("intval", array_column($questions, "id")));
  $rows = $pdo->query("SELECT * FROM answers WHERE question_id IN ($qids) ORDER BY id")->fetchAll();
  foreach ($rows as $r) {
    $answers[$r["question_id"]][] = $r;
  }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>tests · Preguntas</title>
  <link rel="stylesheet" href="styles.css">
  <script>
    function addAnswerField() {
      const wrap = document.getElementById('answers');
      const idx = wrap.children.length;
      const row = document.createElement('div');
      row.className = 'row';
      row.innerHTML = `<input name="answers[]" placeholder="Respuesta ${idx+1}" required>
                       <label class="small"><input type="radio" name="correct" value="${idx}"> Correcta</label>`;
      wrap.appendChild(row);
    }
    document.addEventListener('DOMContentLoaded', () => {
      for (let i=0;i<2;i++) addAnswerField();
      document.getElementById('addAnsBtn').addEventListener('click', e => {
        e.preventDefault(); addAnswerField();
      });
    });
  </script>
</head>
<body>
<header class="topbar">
  <div class="brand">tests</div>
  <nav>
    <a href="dashboard.php">Panel</a>
    <a href="exams.php">Exámenes</a>
    <a href="results.php?exam_id=<?php echo (int)$exam_id; ?>">Resultados</a>
    <a href="logout.php">Salir</a>
  </nav>
</header>

<main class="container">
  <h1><?php echo h($exam["title"]); ?> · Preguntas</h1>
  <?php if (!empty($msg)): ?><div class="ok"><?php echo h($msg); ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="alert"><?php echo h($error); ?></div><?php endif; ?>

  <section class="card">
    <h2>Nueva pregunta</h2>
    <form method="post" class="grid2">
      <label class="col-2">Enunciado
        <textarea name="qtext" required></textarea>
      </label>
      <label>Puntos si acierta
        <input type="number" step="0.01" name="pp" value="1" required>
      </label>
      <label>Puntos si falla
        <input type="number" step="0.01" name="pn" value="0" required>
      </label>
      <div class="col-2">
        <div class="row head"><strong>Respuestas (elige una correcta)</strong></div>
        <div id="answers"></div>
        <button id="addAnsBtn" class="btn ghost small">+ Añadir respuesta</button>
      </div>
      <button class="btn col-2" name="add_q">Guardar pregunta</button>
    </form>
  </section>

  <section class="card">
    <h2>Listado</h2>
    <ol class="qa">
      <?php foreach ($questions as $q): ?>
        <li>
          <div class="qhead">
            <strong><?php echo h($q["text"]); ?></strong>
            <span class="muted">(+<?php echo h($q["points_positive"]); ?> / −<?php echo h($q["points_negative"]); ?>)</span>
          </div>
          <ul class="alist">
            <?php foreach (($answers[$q["id"]] ?? []) as $a): ?>
              <li><?php echo h($a["text"]); ?> <?php if ($a["is_correct"]): ?><span class="badge">correcta</span><?php endif; ?></li>
            <?php endforeach; ?>
          </ul>
          <form method="post" onsubmit="return confirm('¿Eliminar esta pregunta?');">
            <input type="hidden" name="qid" value="<?php echo (int)$q["id"]; ?>">
            <button class="btn danger small" name="delete_q">Eliminar</button>
          </form>
        </li>
      <?php endforeach; ?>
      <?php if (empty($questions)): ?><li class="muted">Aún no hay preguntas.</li><?php endif; ?>
    </ol>
  </section>
</main>
</body>
</html>
