<?php
declare(strict_types=1);
require __DIR__ . "/config.php";

$token = $_GET["token"] ?? "";
$stmt = $pdo->prepare("SELECT * FROM exams WHERE token = ?");
$stmt->execute([$token]);
$exam = $stmt->fetch();
if (!$exam) { http_response_code(404); echo "Examen no encontrado."; exit; }

// Cargar preguntas y respuestas
$qrows = $pdo->prepare("SELECT * FROM questions WHERE exam_id = ? ORDER BY id");
$qrows->execute([$exam["id"]]);
$questions = $qrows->fetchAll();

$answers = [];
if ($questions) {
  $qids = implode(",", array_map("intval", array_column($questions, "id")));
  $rows = $pdo->query("SELECT * FROM answers WHERE question_id IN ($qids) ORDER BY id")->fetchAll();
  foreach ($rows as $r) { $answers[$r["question_id"]][] = $r; }
}

$now_open = is_exam_open($exam);
$too_early = false; $too_late = false;
if (!empty($exam["start_at"])) { $too_early = (new DateTime() < new DateTime($exam["start_at"])); }
if (!empty($exam["end_at"]))   { $too_late  = (new DateTime() > new DateTime($exam["end_at"])); }

$submitted_id = null;

if ($_SERVER["REQUEST_METHOD"] === "POST" && $now_open) {
  $name = trim($_POST["student_name"] ?? "");
  $surnames = trim($_POST["student_surnames"] ?? "");
  $email = trim($_POST["student_email"] ?? "");
  $sid = trim($_POST["student_id"] ?? "");

  if ($name && $surnames && $email && $sid) {
    $pdo->beginTransaction();
    try {
      $pdo->prepare("INSERT INTO submissions (exam_id,student_name,student_surnames,student_email,student_id,submitted_at,score) VALUES (?,?,?,?,?,datetime('now'),0)")
          ->execute([$exam["id"], $name, $surnames, $email, $sid]);
      $submission_id = (int)$pdo->lastInsertId();

      $score = 0.0;
      foreach ($questions as $q) {
        $chosen = isset($_POST["q_" . $q["id"]]) ? (int)$_POST["q_" . $q["id"]] : null;
        $pdo->prepare("INSERT INTO responses (submission_id,question_id,answer_id) VALUES (?,?,?)")
            ->execute([$submission_id, $q["id"], $chosen]);
        if ($chosen) {
          $ar = $pdo->prepare("SELECT is_correct FROM answers WHERE id = ? AND question_id = ?");
          $ar->execute([$chosen, $q["id"]]);
          $row = $ar->fetch();
          if ($row && (int)$row["is_correct"] === 1) {
            $score += (float)$q["points_positive"];
          } else {
            $score -= (float)$q["points_negative"];
          }
        }
      }
      $pdo->prepare("UPDATE submissions SET score = ? WHERE id = ?")->execute([$score, $submission_id]);
      $pdo->commit();
      $submitted_id = $submission_id;
    } catch (Throwable $e) {
      $pdo->rollBack();
      $error = "No se pudo enviar el examen: " . h($e->getMessage());
    }
  } else {
    $error = "Rellena tus datos personales.";
  }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title><?php echo h($exam["title"]); ?> · tests</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
<main class="container narrow">
  <h1><?php echo h($exam["title"]); ?></h1>
  <p class="muted"><?php echo nl2br(h($exam["description"] ?? "")); ?></p>

  <?php if (!$now_open): ?>
    <div class="alert">
      <?php if ($too_early): ?>
        Este examen aún no está abierto.
      <?php elseif ($too_late): ?>
        Este examen ya ha cerrado.
      <?php else: ?>
        Examen no disponible.
      <?php endif; ?>
    </div>
  <?php elseif ($submitted_id): ?>
    <div class="ok">
      ¡Envío registrado! Gracias por completar el examen.
    </div>
  <?php else: ?>
    <?php if (!empty($error)): ?><div class="alert"><?php echo h($error); ?></div><?php endif; ?>
    <form method="post" class="card">
      <h2>Datos del estudiante</h2>
      <div class="grid2">
        <label>Nombre
          <input name="student_name" required>
        </label>
        <label>Apellidos
          <input name="student_surnames" required>
        </label>
        <label>Email
          <input type="email" name="student_email" required>
        </label>
        <label>Identificador (DNI/NIE/Pasaporte)
          <input name="student_id" required>
        </label>
      </div>

      <h2>Cuestionario</h2>
      <ol class="qa">
        <?php foreach ($questions as $q): ?>
          <li>
            <div class="qhead"><strong><?php echo h($q["text"]); ?></strong> <span class="muted">(+<?php echo h($q["points_positive"]); ?> / −<?php echo h($q["points_negative"]); ?>)</span></div>
            <ul class="alist">
              <?php foreach (($answers[$q["id"]] ?? []) as $a): ?>
                <li>
                  <label class="row">
                    <input type="radio" name="q_<?php echo (int)$q["id"]; ?>" value="<?php echo (int)$a["id"]; ?>">
                    <span><?php echo h($a["text"]); ?></span>
                  </label>
                </li>
              <?php endforeach; ?>
            </ul>
          </li>
        <?php endforeach; ?>
        <?php if (empty($questions)): ?>
          <li class="muted">El cuestionario aún no contiene preguntas.</li>
        <?php endif; ?>
      </ol>

      <button class="btn" type="submit">Enviar examen</button>
    </form>
  <?php endif; ?>
</main>
</body>
</html>
