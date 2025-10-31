<?php
declare(strict_types=1);
require __DIR__ . "/config.php";
if (is_logged()) { header("Location: dashboard.php"); } else { header("Location: login.php"); }
exit; ?>