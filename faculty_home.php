<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_role('faculty');

$pdo = db();
$fid = current_uid();

/*
|--------------------------------------------------------------------------
| Logged-in faculty details
|--------------------------------------------------------------------------
*/

$me = find_account('faculty', 'id', $fid);

if (!$me) {
    logout();
    redirect('login.php');
}

/*
|--------------------------------------------------------------------------
| Fetch faculty duties
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        cf.exam_id,
        cf.classroom_id,
        cf.duty_date,

        e.title,
        e.exam_date,
        e.start_time,
        e.end_time,

        c.room_no,
        c.building,

        (
            SELECT COUNT(*)
            FROM seating s
            WHERE s.exam_id = cf.exam_id
              AND s.classroom_id = cf.classroom_id
        ) AS students

    FROM classroom_faculty cf

    INNER JOIN exams e
        ON e.id = cf.exam_id

    INNER JOIN classrooms c
        ON c.id = cf.classroom_id

    WHERE cf.faculty_id = ?

    ORDER BY cf.duty_date, e.start_time, c.room_no
";

$st = $pdo->prepare($sql);
$st->execute([$fid]);

$duties = $st->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Fetch other faculty members assigned to the same hall
|--------------------------------------------------------------------------
*/

$colleagues = [];

$other = $pdo->prepare("
    SELECT f.full_name
    FROM classroom_faculty cf

    INNER JOIN faculty f
        ON f.id = cf.faculty_id

    WHERE cf.exam_id = ?
      AND cf.classroom_id = ?
      AND cf.duty_date = ?
      AND cf.faculty_id <> ?

    ORDER BY f.full_name
");

foreach ($duties as $d) {

    $other->execute([
        $d['exam_id'],
        $d['classroom_id'],
        $d['duty_date'],
        $fid
    ]);

    $key = $d['exam_id'] . '-' .
           $d['classroom_id'] . '-' .
           $d['duty_date'];

    $colleagues[$key] = $other->fetchAll(PDO::FETCH_COLUMN);
}

/*
|--------------------------------------------------------------------------
| Upcoming and past duties
|--------------------------------------------------------------------------
*/

$today = date('Y-m-d');

$upcoming = array_filter(
    $duties,
    fn($x) => $x['duty_date'] !== null
        && $x['duty_date'] >= $today
);

$past = array_filter(
    $duties,
    fn($x) => $x['duty_date'] !== null
        && $x['duty_date'] < $today
);

/*
|--------------------------------------------------------------------------
| Duty table
|--------------------------------------------------------------------------
*/

function duty_table(array $rows, array $colleagues): void
{
?>
    <div class="card mb-4">
        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead>
                    <tr>
                        <th>Exam</th>
                        <th>Duty Date</th>
                        <th>Exam Date</th>
                        <th>Time</th>
                        <th>Classroom</th>
                        <th>Students</th>
                        <th>Other Faculty</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($rows as $x):

                    $key = $x['exam_id'] . '-' .
                           $x['classroom_id'] . '-' .
                           $x['duty_date'];

                    $names = $colleagues[$key] ?? [];

                ?>

                    <tr>

                        <td>
                            <?= e($x['title']) ?>
                        </td>

                        <td class="text-nowrap">
                            <?= e(fmt_date($x['duty_date'])) ?>
                        </td>

                        <td class="text-nowrap">
                            <?= e(fmt_date($x['exam_date'])) ?>
                        </td>

                        <td class="text-nowrap">
                            <?= e(fmt_time($x['start_time'])) ?>
                            –
                            <?= e(fmt_time($x['end_time'])) ?>
                        </td>

                        <td>
                            Room <?= e($x['room_no']) ?>

                            <?php if (!empty($x['building'])): ?>
                                <br>
                                <small class="text-muted">
                                    <?= e($x['building']) ?>
                                </small>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?= (int)$x['students'] ?>
                        </td>

                        <td>
                            <?php if (!empty($names)): ?>

                                <?= e(implode(', ', $names)) ?>

                            <?php else: ?>

                                <span class="text-muted">—</span>

                            <?php endif; ?>
                        </td>

                        <td class="text-end">

                            <a
                                class="btn btn-sm btn-brand"
                                href="print_hall.php?exam_id=<?= (int)$x['exam_id'] ?>&room_id=<?= (int)$x['classroom_id'] ?>"
                            >
                                Student List
                            </a>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>
    </div>
<?php
}

/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
*/

$pageTitle = 'My Duties';

require __DIR__ . '/includes/header.php';
?>

<div class="mb-4">
    <p class="text-muted">
        <?= e($me['name']) ?>
        · Employee ID
        <?= e($me['login_id']) ?>
    </p>
</div>

<h2 class="h5 mb-3">
    Upcoming Supervision Duties
</h2>

<?php if (!empty($upcoming)): ?>

    <?php duty_table($upcoming, $colleagues); ?>

<?php else: ?>

    <div class="card mb-4">
        <div class="card-body text-muted">
            You have no upcoming supervision duties.
        </div>
    </div>

<?php endif; ?>


<?php if (!empty($past)): ?>

    <h2 class="h5 mb-3">
        Past Duties
    </h2>

    <?php duty_table($past, $colleagues); ?>

<?php endif; ?>


<?php require __DIR__ . '/includes/footer.php'; ?>
