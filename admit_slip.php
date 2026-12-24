<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/print_head.php';

$examId    = get_int('exam_id');
$roomId    = get_int('room_id');
$studentId = get_int('student_id');
$exam      = find_exam($examId);
if (!$exam) {
    http_response_code(404);
    exit('Exam not found.');
}

$role = current_role();
$back = 'seating_chart.php?exam_id=' . $examId;

if ($role === 'student') {
    // A student can only ever get their own slip, whatever is typed in the address bar.
    $studentId = current_uid();
    $roomId    = 0;
    $back      = 'student_home.php';
} elseif ($role !== 'admin') {
    http_response_code(403);
    exit('You do not have access to this page.');
}

$rows = seating_rows($examId, $roomId);
if ($studentId > 0) {
    $rows = array_values(array_filter($rows, fn($r) => (int)$r['student_id'] === $studentId));
}
usort($rows, fn($a, $b) => strnatcasecmp($a['roll_no'], $b['roll_no']));

print_head('Admit slips', $back);
?>
<?php if (!$rows): ?>
  <p>No seating plan has been generated for this exam yet.</p>
<?php endif; ?>

<div class="slip-sheet">
<?php foreach ($rows as $r): ?>
  <div class="slip">
    <div class="slip-title"><?= e(INSTITUTION_NAME) ?><br><small><?= e($exam['title']) ?> – Admit Slip</small></div>
    <dl>
      <dt>Name</dt><dd><?= e($r['student_name']) ?></dd>
      <dt>PRN No.</dt><dd><?= e($r['roll_no']) ?></dd>
      <dt>Department</dt><dd><?= e($r['dept_name']) ?> · Sem <?= (int)$r['semester'] ?></dd>
      <dt>Subject</dt><dd><?= e($r['subject_code']) ?> – <?= e($r['subject_name']) ?></dd>
      <dt>Date &amp; time</dt><dd><?= e(fmt_date($exam['exam_date'])) ?>, <?= e(fmt_time($exam['start_time'])) ?> – <?= e(fmt_time($exam['end_time'])) ?></dd>
      <dt>Room</dt><dd><?= e($r['room_no']) ?><?= $r['building'] !== '' ? ' (' . e($r['building']) . ')' : '' ?></dd>
      <dt>Seat</dt><dd class="seat-big"><?= e(seat_label((int)$r['seat_row'], (int)$r['seat_col'])) ?></dd>
    </dl>
    <div class="slip-sign"><span>Student signature</span><span>Controller of Examinations</span></div>
  </div>
<?php endforeach; ?>
</div>
<?php print_foot(); ?>