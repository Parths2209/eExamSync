<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_role('student');

$pdo = db();
$sid = current_uid();

$st = $pdo->prepare(
    'SELECT s.roll_no, s.name, s.semester, s.department_id, d.code AS dept_code, d.name AS dept_name
       FROM students s JOIN departments d ON d.id = s.department_id
      WHERE s.id = ?'
);
$st->execute([$sid]);
$me = $st->fetch();
if (!$me) {            // the student record was deleted while signed in
    logout();
    redirect('login.php');
}

// Only this student's own seats.
$st = $pdo->prepare(
    'SELECT e.id AS exam_id, e.title, e.exam_date, e.start_time, e.end_time,
            sub.code AS subject_code, sub.name AS subject_name,
            c.room_no, c.building, sg.seat_row, sg.seat_col
       FROM seating sg
       JOIN exams e       ON e.id = sg.exam_id
       JOIN subjects sub  ON sub.id = sg.subject_id
       JOIN classrooms c  ON c.id = sg.classroom_id
      WHERE sg.student_id = ?
      ORDER BY e.exam_date, e.start_time'
);
$st->execute([$sid]);
$seated = $st->fetchAll();

// Exams this student must write, but whose seating is not generated yet.
$st = $pdo->prepare(
    'SELECT DISTINCT e.id, e.title, e.exam_date, e.start_time, e.end_time
       FROM exams e
       JOIN exam_subjects es ON es.exam_id = e.id
       JOIN subjects sub     ON sub.id = es.subject_id
      WHERE sub.department_id = ? AND sub.semester = ?
        AND NOT EXISTS (SELECT 1 FROM seating sg WHERE sg.exam_id = e.id AND sg.student_id = ?)
      ORDER BY e.exam_date, e.start_time'
);
$st->execute([$me['department_id'], $me['semester'], $sid]);
$waiting = $st->fetchAll();

$today    = date('Y-m-d');
$upcoming = array_filter($seated, fn($x) => $x['exam_date'] >= $today);
$past     = array_filter($seated, fn($x) => $x['exam_date'] < $today);

$pageTitle = 'My Exams';
require __DIR__ . '/includes/header.php';
?>
<div class="card mb-4">
  <div class="card-body">
    <div class="row">
      <div class="col-md-3"><div class="stat-label">Name</div><strong><?= e($me['name']) ?></strong></div>
      <div class="col-md-3"><div class="stat-label">PRN</div><strong><?= e($me['roll_no']) ?></strong></div>
      <div class="col-md-4"><div class="stat-label">Department</div><strong><?= e($me['dept_name']) ?></strong></div>
      <div class="col-md-2"><div class="stat-label">Semester</div><strong><?= (int)$me['semester'] ?></strong></div>
    </div>
  </div>
</div>

<?php
function exam_table(array $rows, bool $showSlip): void
{ ?>
  <div class="card mb-4">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead>
          <tr><th>Exam</th><th>Subject</th><th>Date</th><th>Time</th><th>Hall</th><th>Seat</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $x): ?>
          <tr>
            <td><?= e($x['title']) ?></td>
            <td><?= e($x['subject_code']) ?> – <?= e($x['subject_name']) ?></td>
            <td class="text-nowrap"><?= e(fmt_date($x['exam_date'])) ?></td>
            <td class="text-nowrap"><?= e(fmt_time($x['start_time'])) ?> – <?= e(fmt_time($x['end_time'])) ?></td>
            <td>Room <?= e($x['room_no']) ?><?= $x['building'] !== '' ? '<br><small class="text-muted">' . e($x['building']) . '</small>' : '' ?></td>
            <td><strong class="fs-5"><?= e(seat_label((int)$x['seat_row'], (int)$x['seat_col'])) ?></strong></td>
            <td class="text-end">
              <?php if ($showSlip): ?>
                <a class="btn btn-sm btn-outline-primary" href="admit_slip.php?exam_id=<?= (int)$x['exam_id'] ?>">Admit slip</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php } ?>

<h2 class="h5 mb-3">Upcoming exams</h2>
<?php if ($upcoming): exam_table($upcoming, true); else: ?>
  <div class="card mb-4"><div class="card-body text-muted">No upcoming exam with a published seat.</div></div>
<?php endif; ?>

<?php if ($waiting): ?>
  <h2 class="h5 mb-3">Seating not published yet</h2>
  <div class="card mb-4">
    <ul class="list-group list-group-flush">
      <?php foreach ($waiting as $x): ?>
        <li class="list-group-item">
          <?= e($x['title']) ?> · <?= e(fmt_date($x['exam_date'])) ?>,
          <?= e(fmt_time($x['start_time'])) ?> – <?= e(fmt_time($x['end_time'])) ?>
          <span class="text-muted">– your hall and seat will appear here once the examination cell publishes them.</span>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<?php if ($past): ?>
  <h2 class="h5 mb-3">Past exams</h2>
  <?php exam_table($past, false); ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
