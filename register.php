<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}
if (is_faculty_logged_in()) {
    redirect('faculty_home.php');
}
if (is_student_logged_in()) {
    redirect('student_home.php');
}

$error = '';
$success = '';
$role = 'student';
$loginId = '';
$dob = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $role = post_str('role');
    $loginId = post_str('login_id');
    $dob = post_str('dob');

    if (!in_array($role, ['student', 'faculty'], true)) {
        $error = 'Please select Student or Faculty.';
    } elseif ($loginId === '' || $dob === '') {
        $error = 'Please complete all fields.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
        $error = 'Enter date of birth in YYYY-MM-DD format.';
    } else {
        try {
            $pdo = db();

            // Do not allow public administrator registration. The person must
            // already exist in the college's student/faculty records.
            if ($role === 'student') {
                $stmt = $pdo->prepare('SELECT id, roll_no, name, dob FROM students WHERE roll_no = ? LIMIT 1');
                $stmt->execute([$loginId]);
                $person = $stmt->fetch();
                $personId = $person ? (int)$person['id'] : 0;
                $fullName = $person ? (string)$person['name'] : '';
                $storedDob = $person ? (string)($person['dob'] ?? '') : '';
                $foreignColumn = 'student_id';
            } else {
                $stmt = $pdo->prepare('SELECT id, faculty_uid, full_name, dob FROM faculty WHERE faculty_uid = ? AND is_active = 1 LIMIT 1');
                $stmt->execute([$loginId]);
                $person = $stmt->fetch();
                $personId = $person ? (int)$person['id'] : 0;
                $fullName = $person ? (string)$person['full_name'] : '';
                $storedDob = $person ? (string)($person['dob'] ?? '') : '';
                $foreignColumn = 'faculty_id';
            }

            if (!$person || $storedDob === '' || !hash_equals($storedDob, $dob)) {
                $error = 'No matching student/faculty record was found. Check the ID and date of birth, or contact your administrator.';
            } else {
                $check = $pdo->prepare('SELECT id FROM user_accounts WHERE login_id = ? OR ' . $foreignColumn . ' = ? LIMIT 1');
                $check->execute([$loginId, $personId]);

                if ($check->fetch()) {
                    $error = 'An account is already registered for this ID. Please log in instead.';
                } else {
                    // DOB is used only as the initial password for this demo.
                    // password_hash stores a one-way hash, not the DOB itself.
                    $passwordHash = password_hash($dob, PASSWORD_DEFAULT);
                    if ($role === 'student') {
                        $insert = $pdo->prepare("INSERT INTO user_accounts (role, login_id, password_hash, full_name, student_id) VALUES ('student', ?, ?, ?, ?)");
                    } else {
                        $insert = $pdo->prepare("INSERT INTO user_accounts (role, login_id, password_hash, full_name, faculty_id) VALUES ('faculty', ?, ?, ?, ?)");
                    }
                    $insert->execute([$loginId, $passwordHash, $fullName, $personId]);
                    $success = 'Registration successful! You can now log in using your ID and date of birth.';
                    $loginId = '';
                    $dob = '';
                }
            }
        } catch (PDOException $ex) {
            // Avoid exposing database credentials or internal SQL details in the browser.
            $error = 'Registration could not be completed. Confirm the database tables are set up, then try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | e-ExamSync</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:"Segoe UI",Arial,sans-serif;min-height:100vh;background:#f4f7fb;color:#17243a}
        .navbar{min-height:82px;padding:15px 6%;background:#fff;display:flex;align-items:center;justify-content:space-between;gap:20px;box-shadow:0 3px 18px rgba(20,40,75,.07)}
        .logo{display:flex;align-items:center;gap:12px;text-decoration:none;color:#142b50}
        .logo-icon{width:48px;height:48px;display:flex;align-items:center;justify-content:center;border-radius:14px;background:linear-gradient(135deg,#173b70,#168bba);color:#fff;font-size:23px;font-weight:800}
        .logo-name{font-size:25px;font-weight:800;letter-spacing:-.8px}.logo-name span{color:#168bba}
        .caption{display:block;margin-top:2px;font-size:10px;letter-spacing:1.4px;color:#718096;font-weight:600}
        nav{display:flex;align-items:center;gap:8px;flex-wrap:wrap}nav a{text-decoration:none;color:#34445c;font-size:14px;font-weight:600;padding:11px 15px;border-radius:9px}nav a:hover{color:#087fa8;background:#eef8fc}.login-link{border:1px solid #168bba;color:#087fa8}nav .register-link{background:#173b70;color:#fff}
        main{min-height:calc(100vh - 130px);display:flex;align-items:center;justify-content:center;padding:40px 16px;background:radial-gradient(circle at 10% 10%,rgba(22,139,186,.08),transparent 30%),#f4f7fb}
        .card{width:100%;max-width:470px;background:#fff;border:1px solid #e6edf5;border-radius:20px;padding:36px;box-shadow:0 16px 50px rgba(27,49,79,.1)}
        .card h1{text-align:center;color:#173b70;font-size:28px;margin-bottom:8px}.subtitle{text-align:center;color:#778398;font-size:14px;line-height:1.6;margin-bottom:25px}
        label{display:block;margin:17px 0 8px;font-size:13px;font-weight:700;color:#34445c}input,select{width:100%;padding:13px 14px;border:1px solid #dbe3ed;border-radius:10px;background:#fbfcfe;font-size:14px;outline:none}input:focus,select:focus{border-color:#168bba;box-shadow:0 0 0 3px rgba(22,139,186,.12)}
        .help{margin-top:7px;color:#778398;font-size:12px;line-height:1.5}.btn{width:100%;margin-top:22px;padding:14px;border:0;border-radius:10px;background:linear-gradient(135deg,#173b70,#087fa8);color:white;font-weight:700;font-size:15px;cursor:pointer}.btn:hover{filter:brightness(1.08)}
        .message{padding:12px;border-radius:9px;font-size:13px;line-height:1.5;margin-bottom:16px}.error{background:#fff0f0;color:#b42318}.success{background:#eaf8ef;color:#176b36}.bottom{text-align:center;margin-top:20px;font-size:13px;color:#778398}.bottom a{color:#087fa8;font-weight:700;text-decoration:none}.footer{text-align:center;padding:18px;color:#778398;font-size:12px}
        @media(max-width:650px){.navbar{flex-direction:column;padding:16px 5%}.logo-name{font-size:23px}nav{justify-content:center}nav a{padding:9px 10px;font-size:13px}.card{padding:28px 22px}}
    </style>
</head>
<body>
<header class="navbar">
    <a href="index.php" class="logo">
        <div class="logo-icon">E</div>
        <div><div class="logo-name">e-Exam<span>Sync</span></div><span class="caption">SMART EXAM MANAGEMENT</span></div>
    </a>
    <nav aria-label="Main navigation">
        <a href="index.php">Home</a>
        <a href="about.php">About</a>
        <a class="login-link" href="login.php">Login</a>
        <a class="register-link" href="register.php">Register</a>
    </nav>
</header>
<main>
    <section class="card">
        <h1>Create Your Account</h1>
        <p class="subtitle">Register an existing student or faculty record for e-ExamSync.</p>

        <?php if ($error !== ''): ?><div class="message error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success !== ''): ?><div class="message success"><?= e($success) ?> <a href="login.php">Go to Login</a></div><?php endif; ?>

        <form method="post" action="register.php">
            <?= csrf_field() ?>
            <label for="role">Account Type</label>
            <select id="role" name="role" required>
                <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Student</option>
                <option value="faculty" <?= $role === 'faculty' ? 'selected' : '' ?>>Faculty</option>
            </select>

            <label for="login_id">PRN Number / Faculty ID</label>
            <input type="text" id="login_id" name="login_id" value="<?= e($loginId) ?>" placeholder="Enter your registered ID" required autocomplete="username">

            <label for="dob">Date of Birth</label>
            <input type="date" id="dob" name="dob" value="<?= e($dob) ?>" required autocomplete="bday">
            <p class="help">Use the date of birth already recorded by your administrator. It will be your initial password.</p>

            <button class="btn" type="submit">Register Account &rarr;</button>
        </form>
        <p class="bottom">Already registered? <a href="login.php">Sign in</a></p>
        <p class="help" style="margin-top:18px">Note: This form cannot create administrator accounts or add new student/faculty records. Your ID and date of birth must already exist in the database.</p>
    </section>
</main>
<footer class="footer">&copy; <?= date('Y') ?> e-ExamSync | Exam Seating Arrangement System</footer>
</body>
</html>
