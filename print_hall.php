<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/print_head.php';

$examId = get_int('exam_id');
$roomId = get_int('room_id');
$exam   = find_exam($examId);
if (!$exam) {
    http_response_code(404);
    exit('Exam not found.');
}

$role    = current_role();
$back    = 'seating_chart.php?exam_id=' . $examId;
$allowed = [];

if ($role === 'faculty') {
    // Faculty may open only the halls they have been assigned to supervise in this exam.
    $back = 'faculty_home.php';
    $st = db()->prepare('SELECT classroom_id FROM classroom_faculty WHERE exam_id = ? AND faculty_id = ?');
    $st->execute([$examId, current_uid()]);
    $allowed = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    if (!$allowed || ($roomId > 0 && !in_array($roomId, $allowed, true))) {
        http_response_code(403);
        exit('You are not assigned to supervise this hall.');
    }
} elseif ($role !== 'admin') {
    http_response_code(403);
    exit('You do not have access to this page.');
}

$byRoom = [];
foreach (seating_rows($examId, $roomId) as $r) {
    if ($role === 'faculty' && !in_array((int)$r['classroom_id'], $allowed, true)) {
        continue;
    }
    $byRoom[(int)$r['classroom_id']][] = $r;
}

print_head('Hall-wise student list', $back);
?>
<?php if (!$byRoom): ?>
  <p>No seating plan has been generated for this exam yet.</p>
<?php endif; ?>

<?php foreach ($byRoom as $rows): $first = $rows[0]; ?>
  <section class="hall-page">
    <div class="report-head">
      <h1><?= e(INSTITUTION_NAME) ?></h1>
      <h2><?= e($exam['title']) ?></h2>
      <div class="meta">
        <?= e(fmt_date($exam['exam_date'])) ?> · <?= e(fmt_time($exam['start_time'])) ?> – <?= e(fmt_time($exam['end_time'])) ?>
        · <strong>Room <?= e($first['room_no']) ?></strong><?= $first['building'] !== '' ? ' (' . e($first['building']) . ')' : '' ?>
        · <?= count($rows) ?> students
      </div>
    </div>

    <table class="report-table">
      <thead>
        <tr><th>#</th><th>Seat</th><th>Roll no.</th><th>Name</th><th>Dept / Sem</th><th>Subject</th><th class="sign-col">Signature</th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><strong><?= e(seat_label((int)$r['seat_row'], (int)$r['seat_col'])) ?></strong></td>
          <td><?= e($r['roll_no']) ?></td>
          <td><?= e($r['student_name']) ?></td>
          <td><?= e($r['dept_code']) ?> / <?= (int)$r['semester'] ?></td>
          <td><?= e($r['subject_code']) ?></td>
          <td></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <p class="mt-4" style="display:flex;justify-content:space-between">
      <span>Invigilator name &amp; signature: ______________________</span>
      <span>Present: ______ &nbsp; Absent: ______</span>
    </p>
  </section>
<?php endforeach; ?>
<?php print_foot(); ?>
