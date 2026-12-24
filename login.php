<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

// Redirect users who are already logged in.
if (is_logged_in()) {
    redirect('dashboard.php');
}
if (is_faculty_logged_in()) {
    redirect('faculty_home.php');
}
if (is_student_logged_in()) {
    redirect('student_home.php');
}

$roles = [
    'student' => ['label' => 'Student', 'id' => 'PRN Number'],
    'faculty' => ['label' => 'Faculty', 'id' => 'Employee ID'],
    'admin'   => ['label' => 'Administrator', 'id' => 'Username'],
];

$role = 'student';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $loginId = post_str('login_id');
    $password = (string)($_POST['password'] ?? '');

    $picked = post_str('role');
    if (isset($roles[$picked])) {
        $role = $picked;
    }

    if (attempt_login($role, $loginId, $password)) {
        if (is_logged_in()) {
            redirect('dashboard.php');
        }

        if (is_faculty_logged_in()) {
            redirect('faculty_home.php');
        }

        if (is_student_logged_in()) {
            redirect('student_home.php');
        }
    }

    $error = 'Login failed. Check your ID and password, or contact your administrator.';
}
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Login | e-ExamSync</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            min-height: 100vh;
            background: #f4f7fb;
            color: #17243a;
        }

        /* Navbar */

        .navbar-custom {
            min-height: 82px;
            padding: 15px 6%;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            box-shadow: 0 3px 18px rgba(20, 40, 75, .07);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #142b50;
        }

        .logo-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: linear-gradient(135deg, #173b70, #168bba);
            color: #fff;
            font-size: 23px;
            font-weight: 800;
        }

        .logo-name {
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -.8px;
        }

        .logo-name span {
            color: #168bba;
        }

        .caption {
            display: block;
            margin-top: 2px;
            font-size: 10px;
            letter-spacing: 1.4px;
            color: #718096;
            font-weight: 600;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .nav-links a {
            text-decoration: none;
            color: #34445c;
            font-size: 14px;
            font-weight: 600;
            padding: 11px 15px;
            border-radius: 9px;
        }

        .nav-links a:hover {
            color: #087fa8;
            background: #eef8fc;
        }

        .nav-links .login-link {
            border: 1px solid #168bba;
            color: #087fa8;
        }

        .nav-links .register-link {
            background: #173b70;
            color: #fff;
        }

        /* Login section */

        .login-wrap {
            min-height: calc(100vh - 140px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 16px;
            background:
                radial-gradient(circle at 10% 10%, rgba(22, 139, 186, .08), transparent 30%),
                #f4f7fb;
        }

        .login-card {
            width: 100%;
            max-width: 470px;
            background: #fff;
            border: 1px solid #e6edf5;
            border-radius: 20px;
            box-shadow: 0 16px 50px rgba(27, 49, 79, .1);
        }

        .login-card h1 {
            text-align: center;
            color: #173b70;
            font-size: 28px;
            font-weight: 800;
        }

        .subtitle {
            text-align: center;
            color: #778398;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .btn-role {
            color: #173b70;
            border-color: #dbe3ed;
            font-weight: 600;
        }

        .btn-check:checked + .btn-role {
            background: #173b70;
            color: #fff;
            border-color: #173b70;
        }

        .form-control {
            padding: 12px;
            border-radius: 9px;
        }

        .btn-brand {
            background: linear-gradient(135deg, #173b70, #087fa8);
            color: #fff;
            border: none;
            padding: 13px;
            font-weight: 700;
            border-radius: 9px;
        }

        .btn-brand:hover {
            color: #fff;
            filter: brightness(1.08);
        }

        .footer {
            text-align: center;
            padding: 18px;
            color: #778398;
            font-size: 12px;
        }

        @media(max-width: 650px) {
            .navbar-custom {
                flex-direction: column;
                padding: 16px 5%;
            }

            .logo-name {
                font-size: 23px;
            }

            .nav-links {
                justify-content: center;
            }

            .nav-links a {
                padding: 9px 10px;
                font-size: 13px;
            }
        }
    </style>
</head>

<body>

<!-- Navigation Bar -->

<header class="navbar-custom">

    <a href="index.php" class="logo">

        <div class="logo-icon">E</div>

        <div>
            <div class="logo-name">
                e-Exam<span>Sync</span>
            </div>

            <span class="caption">
                SMART EXAM MANAGEMENT
            </span>
        </div>

    </a>

    <nav class="nav-links" aria-label="Main navigation">

        <a href="index.php">Home</a>

        <a href="about.php">About</a>

        <a href="login.php" class="login-link">Login</a>

        <a href="register.php" class="register-link">Register</a>

    </nav>

</header>


<!-- Login Form -->

<div class="login-wrap">

    <div class="card login-card">

        <div class="card-body p-4">

            <h1 class="mb-2">Welcome Back!</h1>

            <p class="subtitle">
                Sign in to your e-ExamSync account.
            </p>

            <?php if ($error !== ''): ?>

                <div class="alert alert-danger py-2">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <form method="post" autocomplete="on">

                <?= csrf_field() ?>

                <!-- Account Type -->

                <label class="form-label fw-semibold">
                    Select Account Type
                </label>

                <div class="btn-group w-100 mb-3"
                     role="group"
                     aria-label="Sign in as">

                    <?php foreach ($roles as $key => $r): ?>

                        <input
                            type="radio"
                            class="btn-check"
                            name="role"
                            id="role-<?= e($key) ?>"
                            value="<?= e($key) ?>"
                            data-idlabel="<?= e($r['id']) ?>"
                            autocomplete="off"
                            <?= $role === $key ? 'checked' : '' ?>
                        >

                        <label
                            class="btn btn-role"
                            for="role-<?= e($key) ?>">

                            <?= e($r['label']) ?>

                        </label>

                    <?php endforeach; ?>

                </div>

                <!-- Login ID -->

                <div class="mb-3">

                    <label class="form-label fw-semibold"
                           for="login_id"
                           id="idLabel">

                        PRN Number

                    </label>

                    <input
                        class="form-control"
                        type="text"
                        id="login_id"
                        name="login_id"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Enter your ID"
                    >

                </div>

                <!-- Password -->

                <div class="mb-3">

                    <label class="form-label fw-semibold"
                           for="password">

                        Password

                    </label>

                    <input
                        class="form-control"
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Enter your password"
                    >

                    <div class="form-text">
                        For first login, use your registered date of birth
                        in YYYY-MM-DD format if your administrator has
                        configured DOB-based login.
                    </div>

                </div>

                <button class="btn btn-brand w-100" type="submit">
                    Sign In
                </button>

                <p class="text-center text-muted small mt-3 mb-0">
                    New user?
                    <a href="register.php"
                       style="color:#087fa8;font-weight:700;text-decoration:none;">
                        Create an account
                    </a>
                </p>

            </form>

        </div>

    </div>

</div>

<footer class="footer">
    &copy; <?= date('Y') ?> e-ExamSync |
    Exam Seating Arrangement System
</footer>

<!-- Dynamic account type label -->

<script>
(function () {

    const radios = document.querySelectorAll('input[name="role"]');
    const label = document.getElementById('idLabel');

    function updateLabel() {

        radios.forEach(function (radio) {

            if (radio.checked) {
                label.textContent = radio.dataset.idlabel;
            }

        });

    }

    radios.forEach(function (radio) {
        radio.addEventListener('change', updateLabel);
    });

    updateLabel();

})();
</script>

</body>
</html>
