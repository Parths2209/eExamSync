<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/*
|--------------------------------------------------------------------------
| Session configuration
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']),
    ]);

    session_start();
}

/*
|--------------------------------------------------------------------------
| Account table configuration
|--------------------------------------------------------------------------
*/

const ACCOUNT_TABLES = [
    'admin' => [
        'table' => 'admins',
        'login' => 'username',
        'name' => 'full_name',
    ],
    'faculty' => [
        'table' => 'faculty',
        'login' => 'faculty_uid',
        'name' => 'full_name',
    ],
    'student' => [
        'table' => 'students',
        'login' => 'roll_no',
        'name' => 'name',
    ],
];

/*
|--------------------------------------------------------------------------
| Current user information
|--------------------------------------------------------------------------
*/

function current_role(): ?string
{
    $role = $_SESSION['role'] ?? null;

    if (
        is_string($role)
        && isset(ACCOUNT_TABLES[$role])
        && !empty($_SESSION['uid'])
    ) {
        return $role;
    }

    return null;
}

function current_uid(): int
{
    return (int)($_SESSION['uid'] ?? 0);
}

function is_logged_in(): bool
{
    return current_role() === 'admin';
}

function is_faculty_logged_in(): bool
{
    return current_role() === 'faculty';
}

function is_student_logged_in(): bool
{
    return current_role() === 'student';
}

/*
|--------------------------------------------------------------------------
| Home page according to role
|--------------------------------------------------------------------------
*/

function home_url(?string $role): string
{
    return match ($role) {
        'admin' => 'dashboard.php',
        'faculty' => 'faculty_home.php',
        'student' => 'student_home.php',
        default => 'login.php',
    };
}

/*
|--------------------------------------------------------------------------
| Login access protection
|--------------------------------------------------------------------------
*/

function require_role(string $role): void
{
    if (current_role() !== $role) {
        redirect(home_url(current_role()));
    }
}

function require_login(): void
{
    require_role('admin');
}

function require_any_login(): void
{
    if (current_role() === null) {
        redirect('login.php');
    }
}

/*
|--------------------------------------------------------------------------
| Find account in original tables
|--------------------------------------------------------------------------
*/

function find_account(
    string $role,
    string $by,
    string|int $value
): ?array {

    $config = ACCOUNT_TABLES[$role] ?? null;

    if ($config === null) {
        return null;
    }

    $table = $config['table'];
    $loginColumn = $config['login'];
    $nameColumn = $config['name'];
    $column = $by === 'id' ? 'id' : $loginColumn;

    if ($role === 'admin') {
        $sql = "SELECT
                    id,
                    {$loginColumn} AS login_id,
                    {$nameColumn} AS name,
                    password_hash,
                    NULL AS dob
                FROM {$table}
                WHERE {$column} = ?
                LIMIT 1";

    } elseif ($role === 'faculty') {
        $sql = "SELECT
                    id,
                    faculty_uid AS login_id,
                    full_name AS name,
                    dob,
                    NULL AS password_hash
                FROM faculty
                WHERE {$column} = ?
                  AND is_active = 1
                LIMIT 1";

    } else {
        $sql = "SELECT
                    id,
                    roll_no AS login_id,
                    name,
                    dob,
                    NULL AS password_hash
                FROM students
                WHERE {$column} = ?
                LIMIT 1";
    }

    $stmt = db()->prepare($sql);
    $stmt->execute([$value]);

    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    return $account ?: null;
}

/*
|--------------------------------------------------------------------------
| Registered accounts (user_accounts) helpers
|--------------------------------------------------------------------------
*/

function registered_account(string $role, int $entityId): ?array
{
    if ($entityId <= 0 || !in_array($role, ['student', 'faculty'], true)) {
        return null;
    }

    $col = $role === 'student' ? 'student_id' : 'faculty_id';

    try {
        $st = db()->prepare("SELECT id, password_hash FROM user_accounts WHERE role = ? AND {$col} = ? LIMIT 1");
        $st->execute([$role, $entityId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return null;   // table not created yet
    }

    return $row ?: null;
}

/** Save a new password hash for the signed-in user (used by change_password.php). */
function store_password(string $role, int $uid, string $hash): void
{
    $pdo = db();

    if ($role === 'admin') {
        $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([$hash, $uid]);
        return;
    }

    if (!in_array($role, ['student', 'faculty'], true)) {
        return;
    }

    $reg = registered_account($role, $uid);
    if ($reg !== null) {
        $pdo->prepare('UPDATE user_accounts SET password_hash = ? WHERE id = ?')->execute([$hash, $reg['id']]);
        return;
    }

    $acc = find_account($role, 'id', $uid);
    if (!$acc) {
        return;
    }

    $col = $role === 'student' ? 'student_id' : 'faculty_id';
    $pdo->prepare("INSERT INTO user_accounts (role, login_id, password_hash, full_name, {$col}) VALUES (?, ?, ?, ?, ?)")
        ->execute([$role, $acc['login_id'], $hash, $acc['name'], $uid]);
}

/*
|--------------------------------------------------------------------------
| Verify legacy passwords
|--------------------------------------------------------------------------
*/

function password_matches(
    string $role,
    array $account,
    string $password
): bool {

    if ($role === 'admin') {
        $hash = $account['password_hash'] ?? '';

        return !empty($hash)
            && password_verify($password, $hash);
    }

    if (in_array($role, ['faculty', 'student'], true)) {
        // A registered account (user_accounts) uses its own hashed password.
        $reg = registered_account($role, (int)($account['id'] ?? 0));
        if ($reg !== null) {
            return password_verify($password, (string)$reg['password_hash']);
        }

        if (empty($account['dob'])) {
            return false;
        }

        return hash_equals((string)$account['dob'], $password);
    }

    return false;
}

/*
|--------------------------------------------------------------------------
| Login using user_accounts
|--------------------------------------------------------------------------
*/

function login_registered_user(
    string $role,
    string $loginId,
    string $password
): bool {

    if (!in_array($role, ['student', 'faculty'], true)) {
        return false;
    }

    $stmt = db()->prepare(
        "SELECT
            id,
            role,
            login_id,
            password_hash,
            full_name,
            student_id,
            faculty_id,
            is_active
         FROM user_accounts
         WHERE login_id = ?
           AND role = ?
         LIMIT 1"
    );

    $stmt->execute([$loginId, $role]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account || !(int)$account['is_active']) {
        return false;
    }

    if (!password_verify($password, $account['password_hash'])) {
        return false;
    }

    // Get the actual student/faculty ID used by the dashboards.
    $entityId = $role === 'student'
        ? (int)($account['student_id'] ?? 0)
        : (int)($account['faculty_id'] ?? 0);

    if ($entityId <= 0) {
        return false;
    }

    // Confirm that the linked student/faculty record still exists.
    $entity = find_account($role, 'id', $entityId);

    if (!$entity) {
        return false;
    }

    session_regenerate_id(true);

    $_SESSION = [];
    $_SESSION['role'] = $role;
    $_SESSION['uid'] = $entityId;
    $_SESSION['name'] = (string)$entity['name'];

    return true;
}

/*
|--------------------------------------------------------------------------
| Main login function
|--------------------------------------------------------------------------
| Supports both:
| attempt_login($role, $loginId, $password)
| attempt_login($loginId, $password)
|--------------------------------------------------------------------------
*/

function attempt_login(
    string $roleOrLoginId,
    string $loginIdOrPassword,
    ?string $password = null
): bool {

    // Three-argument login: role, login ID, password.
    if ($password !== null) {
        $role = $roleOrLoginId;
        $loginId = trim($loginIdOrPassword);
        $userPassword = $password;

    } else {
        // Two-argument login: login ID, password.
        $loginId = trim($roleOrLoginId);
        $userPassword = $loginIdOrPassword;
        $role = '';
    }

    if ($loginId === '' || $userPassword === '') {
        return false;
    }

    // Administrator login.
    if ($role === 'admin' || $role === '') {
        $admin = find_account('admin', 'login', $loginId);

        if ($admin && password_matches('admin', $admin, $userPassword)) {
            session_regenerate_id(true);

            $_SESSION = [];
            $_SESSION['role'] = 'admin';
            $_SESSION['uid'] = (int)$admin['id'];
            $_SESSION['name'] = (string)$admin['name'];

            return true;
        }

        if ($role === 'admin') {
            usleep(400000);
            return false;
        }
    }

    // Student or faculty login.
    $rolesToCheck = $role !== ''
        ? [$role]
        : ['student', 'faculty'];

    foreach ($rolesToCheck as $userRole) {

        if (!in_array($userRole, ['student', 'faculty'], true)) {
            continue;
        }

        // First check registered account and hashed password.
        try {
            if (login_registered_user($userRole, $loginId, $userPassword)) {
                return true;
            }
        } catch (PDOException $e) {
            // user_accounts table missing: fall back to the DOB login below.
            error_log('Registered login error: ' . $e->getMessage());
        }

        // If no registered account exists, allow legacy DOB login.
        $legacyAccount = find_account($userRole, 'login', $loginId);

        if ($legacyAccount) {

            $registeredCheck = registered_account($userRole, (int)$legacyAccount['id']);

            // Do not bypass an existing registered password with DOB.
            if ($registeredCheck !== null) {
                continue;
            }

            if (password_matches($userRole, $legacyAccount, $userPassword)) {
                session_regenerate_id(true);

                $_SESSION = [];
                $_SESSION['role'] = $userRole;
                $_SESSION['uid'] = (int)$legacyAccount['id'];
                $_SESSION['name'] = (string)$legacyAccount['name'];

                return true;
            }
        }
    }

    usleep(400000);
    return false;
}

/*
|--------------------------------------------------------------------------
| Logout
|--------------------------------------------------------------------------
*/

function logout(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $p['path'],
            $p['domain'],
            $p['secure'],
            $p['httponly']
        );
    }

    session_destroy();
}
