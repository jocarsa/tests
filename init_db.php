<?php
// init_db.php – crea/esquema inicial (ejecutar una vez)
declare(strict_types=1);
require __DIR__ . "/config.php";

$sql = <<<SQL
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT UNIQUE NOT NULL,
  username TEXT UNIQUE NOT NULL,
  password_hash TEXT NOT NULL,
  is_admin INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS courses (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  name TEXT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS exams (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  course_id INTEGER,
  title TEXT NOT NULL,
  description TEXT,
  start_at TEXT,
  end_at TEXT,
  token TEXT UNIQUE NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS questions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  exam_id INTEGER NOT NULL,
  text TEXT NOT NULL,
  points_positive REAL NOT NULL DEFAULT 1.0,
  points_negative REAL NOT NULL DEFAULT 0.0,
  FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS answers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  question_id INTEGER NOT NULL,
  text TEXT NOT NULL,
  is_correct INTEGER NOT NULL DEFAULT 0,
  FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS submissions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  exam_id INTEGER NOT NULL,
  student_name TEXT NOT NULL,
  student_surnames TEXT NOT NULL,
  student_email TEXT NOT NULL,
  student_id TEXT NOT NULL,
  submitted_at TEXT NOT NULL,
  score REAL NOT NULL DEFAULT 0.0,
  FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS responses (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  submission_id INTEGER NOT NULL,
  question_id INTEGER NOT NULL,
  answer_id INTEGER,
  FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE,
  FOREIGN KEY (answer_id) REFERENCES answers(id) ON DELETE SET NULL
);
SQL;

$pdo->exec($sql);

// Crear usuario admin por defecto si no existe
$stmt = $pdo->query("SELECT COUNT(*) AS c FROM users");
$count = (int)$stmt->fetch()["c"];
if ($count === 0) {
  $pwd = password_hash("admin123", PASSWORD_DEFAULT);
  $pdo->prepare("INSERT INTO users (name,email,username,password_hash,is_admin) VALUES (?,?,?,?,1)")
      ->execute(["Administrador", "admin@example.com", "admin", $pwd]);
  echo "Base de datos inicializada. Usuario admin/admin123 creado.\n";
} else {
  echo "Esquema asegurado. Ya existían usuarios.\n";
}
?>
