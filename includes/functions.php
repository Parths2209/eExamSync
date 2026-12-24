<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

// ---- Output / input helpers ---------------------------------------------

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function post_str(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

function post_int(string $key): int
{
    return (int)($_POST[$key] ?? 0);
}

function get_int(string $key): int
{
    return (int)($_GET[$key] ?? 0);
}

// ---- CSRF ---------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = (string)($_POST['csrf'] ?? '');
    if (!hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Invalid or expired form. Go back, reload the page and try again.');
    }
}

// ---- Flash messages -----------------------------------------------------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_render(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $cls = $f['type'] === 'error' ? 'danger' : $f['type'];
        $out .= '<div class="alert alert-' . e($cls) . ' alert-dismissible fade show" role="alert">'
              . e($f['message'])
              . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

// ---- Domain helpers -----------------------------------------------------

/** Seat label such as A1, B7 (row letter + column number). */
function seat_label(int $row, int $col): string
{
    return chr(64 + $row) . $col;
}

function fmt_date(string $date): string
{
    return date('d M Y', strtotime($date));
}

function fmt_time(string $time): string
{
    return date('h:i A', strtotime($time));
}

/** Is this a "row is referenced elsewhere" database error? */
function is_fk_error(PDOException $e): bool
{
    return $e->getCode() === '23000' && str_contains($e->getMessage(), '1451');
}

function is_duplicate_error(PDOException $e): bool
{
    return $e->getCode() === '23000' && str_contains($e->getMessage(), '1062');
}

function all_departments(): array
{
    return db()->query('SELECT id, code, name FROM departments ORDER BY name')->fetchAll();
}

function all_exams(): array
{
    return db()->query('SELECT * FROM exams ORDER BY exam_date DESC, start_time DESC')->fetchAll();
}

function find_exam(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM exams WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/**
 * Students who must sit this exam: everyone whose department + semester
 * matches at least one subject of the exam. Each student appears once.
 */
function eligible_students(int $examId): array
{
    $sql = 'SELECT s.id, s.roll_no, s.name, s.department_id, s.semester, MIN(sub.id) AS subject_id
              FROM students s
              JOIN subjects sub
                ON sub.department_id = s.department_id AND sub.semester = s.semester
              JOIN exam_subjects es
                ON es.subject_id = sub.id AND es.exam_id = ?
             GROUP BY s.id, s.roll_no, s.name, s.department_id, s.semester
             ORDER BY s.roll_no';
    $st = db()->prepare($sql);
    $st->execute([$examId]);
    return $st->fetchAll();
}

/** Seating rows for an exam, joined with everything the reports need. */
function seating_rows(int $examId, int $roomId = 0): array
{
    $sql = 'SELECT st.seat_row, st.seat_col, st.classroom_id,
                   s.id AS student_id, s.roll_no, s.name AS student_name, s.semester,
                   d.id AS department_id, d.code AS dept_code, d.name AS dept_name,
                   sub.code AS subject_code, sub.name AS subject_name,
                   c.room_no, c.building, c.seat_rows, c.seat_cols
              FROM seating st
              JOIN students s     ON s.id = st.student_id
              JOIN departments d  ON d.id = s.department_id
              JOIN subjects sub   ON sub.id = st.subject_id
              JOIN classrooms c   ON c.id = st.classroom_id
             WHERE st.exam_id = ?';
    $params = [$examId];
    if ($roomId > 0) {
        $sql .= ' AND st.classroom_id = ?';
        $params[] = $roomId;
    }
    $sql .= ' ORDER BY c.room_no, st.seat_row, st.seat_col';
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/** CSS colour class index for a department+semester group. */
function group_class(int $departmentId, int $semester): string
{
    return 'grp-' . (($departmentId * 7 + $semester) % 8);
}
