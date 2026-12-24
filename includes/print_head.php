<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_any_login();   // each print page then checks which role may see what

/** Opening markup for printable pages (no navigation, print-friendly CSS). */
function print_head(string $title, string $backUrl = 'seating_chart.php'): void
{
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
  <link href="assets/print.css" rel="stylesheet">
</head>
<body class="print-page">
<div class="no-print print-toolbar">
  <button class="btn btn-primary btn-sm" onclick="window.print()">Print</button>
  <a class="btn btn-outline-secondary btn-sm" href="<?= e($backUrl) ?>">Back</a>
</div>
<?php
}

function print_foot(): void
{
    echo "</body>\n</html>\n";
}