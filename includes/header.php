<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_any_login();

$role    = (string)current_role();
$current = basename($_SERVER['SCRIPT_NAME']);

$navByRole = [
    'admin' => [
        'dashboard.php'      => 'Dashboard',
        'departments.php'    => 'Departments',
        'subjects.php'       => 'Subjects',
        'students.php'       => 'Students',
        'faculty.php'        => 'Faculty',
        'classrooms.php'     => 'Classrooms',
        'exams.php'          => 'Exams',
        'generate.php'       => 'Generate Seating',
        'seating_chart.php'  => 'Seating Chart',
        'invigilation.php'   => 'Invigilators',
    ],
    'faculty' => [
        'faculty_home.php'   => 'My Duties',
    ],
    'student' => [
        'student_home.php'   => 'My Exams',
    ],
];
$roleLabel = ['admin' => 'Administrator', 'faculty' => 'Faculty', 'student' => 'Student'][$role];
$nav = $navByRole[$role];
$pageTitle = $pageTitle ?? APP_SUBTITLE;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-xl navbar-dark app-nav">
    <div class="container-fluid px-3">

        <!-- Logo -->
        <a class="navbar-brand me-3" href="<?= e(home_url($role)) ?>">
            <?= e(APP_NAME) ?>
        </a>

        <!-- Mobile Menu -->
        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#nav"
                aria-controls="nav"
                aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="nav">

            <!-- Main Navigation -->
            <ul class="navbar-nav flex-grow-1">
                <?php foreach ($nav as $file => $label): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $current === $file ? 'active' : '' ?>"
                           href="<?= e($file) ?>">
                            <?= e($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <!-- Profile -->
            <div class="dropdown ms-xl-3">
                <button class="btn text-white dropdown-toggle d-flex
                               align-items-center gap-2"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">

                    <span class="text-end">
                        <span class="d-block fw-semibold">
                            <?= e($_SESSION['name'] ?? $roleLabel) ?>
                        </span>
                        <small class="d-block opacity-75">
                            <?= e($roleLabel) ?>
                        </small>
                    </span>

                    <span class="rounded-circle bg-light text-dark
                                 d-flex align-items-center justify-content-center"
                          style="width:36px;height:36px;">
                        <i class="bi bi-person"></i>
                    </span>
                </button>

                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li>
                        <a class="dropdown-item" href="change_password.php">
                            Change Password
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="logout.php">
                            Logout
                        </a>
                    </li>
                </ul>
            </div>

        </div>
    </div>
</nav>
<main class="container-fluid px-4 py-4">
  <h1 class="page-title"><?= e($pageTitle) ?></h1>
  <?= flash_render() ?>