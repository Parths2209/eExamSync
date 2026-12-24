<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();
$examId = get_int('exam_id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action');
    $examId = post_int('exam_id');
    $exam = find_exam($examId);

    if (!$exam) {
        flash('error', 'Choose an exam first.');
        redirect('invigilation.php');
    }

    try {
        if ($action === 'remove') {
            $dutyId = post_int('id');

            $stmt = $pdo->prepare(
                'DELETE FROM classroom_faculty
                 WHERE classroom_id = ? AND faculty_id = ? AND exam_id = ? AND duty_date = ?'
            );

            $stmt->execute([
                post_int('classroom_id'),
                post_int('faculty_id'),
                $examId,
                $exam['exam_date']
            ]);

            flash('success', 'Supervision duty removed.');

        } elseif ($action === 'assign') {
            $roomId = post_int('classroom_id');
            $facultyId = post_int('faculty_id');

            // Verify that this room belongs to the exam seating plan.
            $stmt = $pdo->prepare(
                'SELECT COUNT(*)
                 FROM seating
                 WHERE exam_id = ? AND classroom_id = ?'
            );
            $stmt->execute([$examId, $roomId]);
            $roomExists = (int)$stmt->fetchColumn() > 0;

            // Verify that the faculty member exists and is active.
            $stmt = $pdo->prepare(
                'SELECT faculty_uid, full_name
                 FROM faculty
                 WHERE id = ? AND is_active = 1'
            );
            $stmt->execute([$facultyId]);
            $faculty = $stmt->fetch();

            if (!$roomExists) {
                flash('error', 'That room is not part of this exam seating plan.');

            } elseif (!$faculty) {
                flash('error', 'Choose an active faculty member.');

            } else {
                // Prevent assigning the same faculty member twice to the same room and exam.
                $stmt = $pdo->prepare(
                    'SELECT COUNT(*)
                     FROM classroom_faculty
                     WHERE classroom_id = ?
                       AND faculty_id = ?
                       AND exam_id = ?
                       AND duty_date = ?'
                );
                $stmt->execute([
                    $roomId,
                    $facultyId,
                    $examId,
                    $exam['exam_date']
                ]);

                if ((int)$stmt->fetchColumn() > 0) {
                    flash('error', 'This faculty member is already assigned to that room.');

                } else {
                    // Check whether this faculty member has an overlapping exam duty.
                    $stmt = $pdo->prepare(
                        'SELECT e.title, c.room_no
                         FROM classroom_faculty cf
                         JOIN exams e ON e.id = cf.exam_id
                         JOIN classrooms c ON c.id = cf.classroom_id
                         WHERE cf.faculty_id = ?
                           AND cf.duty_date = ?
                           AND e.exam_date = ?
                           AND e.start_time < ?
                           AND e.end_time > ?
                         LIMIT 1'
                    );

                    $stmt->execute([
                        $facultyId,
                        $exam['exam_date'],
                        $exam['exam_date'],
                        $exam['end_time'],
                        $exam['start_time']
                    ]);

                    $clash = $stmt->fetch();

                    if ($clash) {
                        flash(
                            'error',
                            $faculty['full_name'] . ' already has a duty in Room '
                            . $clash['room_no'] . ' for ' . $clash['title']
                            . ' at an overlapping time.'
                        );
                    } else {
                        $stmt = $pdo->prepare(
                            'INSERT INTO classroom_faculty
                                (classroom_id, faculty_id, exam_id, duty_date)
                             VALUES (?, ?, ?, ?)'
                        );

                        $stmt->execute([
                            $roomId,
                            $facultyId,
                            $examId,
                            $exam['exam_date']
                        ]);

                        flash('success', $faculty['full_name'] . ' assigned successfully.');
                    }
                }
            }
        }
    } catch (PDOException $ex) {
        flash('error', 'Database error while updating supervision duties. Check the classroom_faculty table columns.');
    }

    redirect('invigilation.php?exam_id=' . $examId);
}

$exams = all_exams();
$exam = $examId > 0 ? find_exam($examId) : null;
$rooms = [];
$duties = [];
$facultyList = [];

if ($exam) {
    // Rooms included in the seating plan for this exam.
    $stmt = $pdo->prepare(
        'SELECT c.id, c.room_no, c.building, COUNT(sg.student_id) AS students
         FROM seating sg
         JOIN classrooms c ON c.id = sg.classroom_id
         WHERE sg.exam_id = ?
         GROUP BY c.id, c.room_no, c.building
         ORDER BY c.room_no'
    );
    $stmt->execute([$exam['id']]);
    $rooms = $stmt->fetchAll();

    // Existing duties for this exam.
    $stmt = $pdo->prepare(
        'SELECT cf.classroom_id, cf.faculty_id, f.full_name, f.faculty_uid
         FROM classroom_faculty cf
         JOIN faculty f ON f.id = cf.faculty_id
         WHERE cf.exam_id = ? AND cf.duty_date = ?
         ORDER BY f.full_name'
    );
    $stmt->execute([$exam['id'], $exam['exam_date']]);

    foreach ($stmt->fetchAll() as $duty) {
        $duties[(int)$duty['classroom_id']][] = $duty;
    }

    // Active faculty members available for assignment.
    $facultyList = $pdo->query(
        'SELECT id, faculty_uid, full_name
         FROM faculty
         WHERE is_active = 1
         ORDER BY full_name'
    )->fetchAll();
}

$pageTitle = 'Invigilators';
require __DIR__ . '/includes/header.php';
?>

<form method="get" class="mb-4 d-flex flex-wrap gap-2 align-items-center">
    <select class="form-select w-auto" name="exam_id" onchange="this.form.submit()">
        <option value="0">Select an exam...</option>
        <?php foreach ($exams as $x): ?>
            <option value="<?= (int)$x['id'] ?>"
                <?= $examId === (int)$x['id'] ? 'selected' : '' ?>>
                <?= e($x['title']) ?> · <?= e(fmt_date($x['exam_date'])) ?>
            </option>
        <?php endforeach; ?>
    </select>
</form>

<?php if (!$exam): ?>

    <div class="card">
        <div class="card-body text-muted">
            Select an exam to assign supervisors to its halls.
        </div>
    </div>

<?php elseif (!$rooms): ?>

    <div class="card">
        <div class="card-body">
            No seating plan exists for <strong><?= e($exam['title']) ?></strong> yet.
            <a class="btn btn-brand btn-sm ms-2"
               href="generate.php?exam_id=<?= (int)$exam['id'] ?>">
                Generate seating
            </a>
        </div>
    </div>

<?php else: ?>

    <p class="text-muted">
        <?= e($exam['title']) ?> · <?= e(fmt_date($exam['exam_date'])) ?>,
        <?= e(fmt_time($exam['start_time'])) ?> –
        <?= e(fmt_time($exam['end_time'])) ?>
    </p>

    <?php if (!$facultyList): ?>
        <div class="alert alert-warning">
            No active faculty members found.
            <a href="faculty.php">Add faculty</a> first.
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <?php foreach ($rooms as $room):
            $roomId = (int)$room['id'];
            $assigned = $duties[$roomId] ?? [];
        ?>
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>
                            Room <?= e($room['room_no']) ?>
                            <?= !empty($room['building']) ? ' · ' . e($room['building']) : '' ?>
                        </span>
                        <span class="badge text-bg-secondary">
                            <?= (int)$room['students'] ?> students
                        </span>
                    </div>

                    <div class="card-body">
                        <?php if (!$assigned): ?>
                            <p class="text-danger mb-3">No supervisor assigned yet.</p>
                        <?php else: ?>
                            <ul class="list-group list-group-flush mb-3">
                                <?php foreach ($assigned as $duty): ?>
                                    <li class="list-group-item px-0">
                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <span>
                                                <?= e($duty['full_name']) ?>
                                                <small class="text-muted">
                                                    (<?= e($duty['faculty_uid']) ?>)
                                                </small>
                                            </span>

                                            <form method="post">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="exam_id"
                                                       value="<?= (int)$exam['id'] ?>">
                                                <input type="hidden" name="classroom_id"
                                                       value="<?= $roomId ?>">
                                                <input type="hidden" name="faculty_id"
                                                       value="<?= (int)$duty['faculty_id'] ?>">

                                                <button class="btn btn-sm btn-outline-danger"
                                                        type="submit">
                                                    Remove
                                                </button>
                                            </form>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <?php if ($facultyList): ?>
                            <form method="post" class="d-flex gap-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="assign">
                                <input type="hidden" name="exam_id"
                                       value="<?= (int)$exam['id'] ?>">
                                <input type="hidden" name="classroom_id"
                                       value="<?= $roomId ?>">

                                <select class="form-select form-select-sm"
                                        name="faculty_id" required>
                                    <option value="">Add supervisor...</option>
                                    <?php foreach ($facultyList as $faculty): ?>
                                        <option value="<?= (int)$faculty['id'] ?>">
                                            <?= e($faculty['full_name']) ?>
                                            (<?= e($faculty['faculty_uid']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button class="btn btn-sm btn-brand" type="submit">
                                    Assign
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
