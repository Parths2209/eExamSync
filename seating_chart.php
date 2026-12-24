<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo    = db();
$examId = get_int('exam_id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post_str('action') === 'clear') {
        $pdo->prepare('DELETE FROM seating WHERE exam_id = ?')->execute([post_int('exam_id')]);
        flash('success', 'Seating plan cleared.');
        redirect('seating_chart.php?exam_id=' . post_int('exam_id'));
    }
    redirect('seating_chart.php');
}

$exams = all_exams();
$exam  = $examId > 0 ? find_exam($examId) : null;
$rooms = [];      // classroom_id => ['info' => ..., 'grid' => [row][col] => seating row, 'count' => n]
$legend = [];     // class => label

if ($exam) {
    foreach (seating_rows((int)$exam['id']) as $r) {
        $cid = (int)$r['classroom_id'];
        if (!isset($rooms[$cid])) {
            $rooms[$cid] = [
                'room_no'   => $r['room_no'],
                'building'  => $r['building'],
                'seat_rows' => (int)$r['seat_rows'],
                'seat_cols' => (int)$r['seat_cols'],
                'grid'      => [],
                'count'     => 0,
            ];
        }
        $rooms[$cid]['grid'][(int)$r['seat_row']][(int)$r['seat_col']] = $r;
        $rooms[$cid]['count']++;
        $legend[group_class((int)$r['department_id'], (int)$r['semester'])][$r['dept_code'] . ' · Sem ' . $r['semester']] = true;
    }
}
$totalSeated = array_sum(array_column($rooms, 'count'));

$pageTitle = 'Seating Chart';
require __DIR__ . '/includes/header.php';
?>
<form method="get" class="mb-4 d-flex flex-wrap gap-2 align-items-center">
  <select class="form-select w-auto" name="exam_id" onchange="this.form.submit()">
    <option value="0">Select an exam…</option>
    <?php foreach ($exams as $x): ?>
      <option value="<?= (int)$x['id'] ?>" <?= $examId === (int)$x['id'] ? 'selected' : '' ?>>
        <?= e($x['title']) ?> · <?= e(fmt_date($x['exam_date'])) ?>
      </option>
    <?php endforeach; ?>
  </select>
</form>

<?php if (!$exam): ?>
  <div class="card"><div class="card-body text-muted">Select an exam to see its seating chart.</div></div>

<?php elseif (!$rooms): ?>
  <div class="card"><div class="card-body">
    No seating plan has been generated for <strong><?= e($exam['title']) ?></strong> yet.
    <a class="btn btn-brand btn-sm ms-2" href="generate.php?exam_id=<?= (int)$exam['id'] ?>">Generate seating</a>
  </div></div>

<?php else: ?>
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
    <div>
      <h2 class="h5 mb-1"><?= e($exam['title']) ?></h2>
      <div class="text-muted">
        <?= e(fmt_date($exam['exam_date'])) ?>, <?= e(fmt_time($exam['start_time'])) ?> – <?= e(fmt_time($exam['end_time'])) ?>
        · <?= number_format($totalSeated) ?> students in <?= count($rooms) ?> room(s)
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-outline-primary btn-sm" target="_blank" href="print_hall.php?exam_id=<?= (int)$exam['id'] ?>">Print hall-wise lists</a>
      <a class="btn btn-outline-primary btn-sm" target="_blank" href="admit_slip.php?exam_id=<?= (int)$exam['id'] ?>">Print admit slips</a>
      <a class="btn btn-outline-secondary btn-sm" href="generate.php?exam_id=<?= (int)$exam['id'] ?>">Regenerate</a>
      <form method="post" class="d-inline" onsubmit="return confirm('Clear the whole seating plan for this exam?')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="clear">
        <input type="hidden" name="exam_id" value="<?= (int)$exam['id'] ?>">
        <button class="btn btn-outline-danger btn-sm" type="submit">Clear plan</button>
      </form>
    </div>
  </div>

  <div class="mb-3">
    <?php foreach ($legend as $cls => $labels): ?>
      <?php foreach (array_keys($labels) as $label): ?>
        <span class="legend-chip <?= e($cls) ?>"><?= e($label) ?></span>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>

  <?php foreach ($rooms as $cid => $room): ?>
    <div class="card room-block">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span>Room <?= e($room['room_no']) ?><?= $room['building'] !== '' ? ' · ' . e($room['building']) : '' ?>
          <span class="text-muted fw-normal">– <?= (int)$room['count'] ?> of <?= $room['seat_rows'] * $room['seat_cols'] ?> seats used</span></span>
        <span class="no-print">
          <a class="btn btn-sm btn-outline-primary" target="_blank"
             href="print_hall.php?exam_id=<?= (int)$exam['id'] ?>&room_id=<?= (int)$cid ?>">Hall list</a>
          <a class="btn btn-sm btn-outline-primary" target="_blank"
             href="admit_slip.php?exam_id=<?= (int)$exam['id'] ?>&room_id=<?= (int)$cid ?>">Slips</a>
        </span>
      </div>
      <div class="card-body grid-scroll">
        <div class="board-strip">FRONT / BOARD</div>
        <table class="seat-grid">
          <thead>
            <tr><th></th>
              <?php for ($c = 1; $c <= $room['seat_cols']; $c++): ?><th><?= $c ?></th><?php endfor; ?>
            </tr>
          </thead>
          <tbody>
          <?php for ($r = 1; $r <= $room['seat_rows']; $r++): ?>
            <tr>
              <th><?= e(chr(64 + $r)) ?></th>
              <?php for ($c = 1; $c <= $room['seat_cols']; $c++): $s = $room['grid'][$r][$c] ?? null; ?>
                <?php if ($s): ?>
                  <td class="seat <?= e(group_class((int)$s['department_id'], (int)$s['semester'])) ?>"
                      title="<?= e($s['student_name'] . ' · ' . $s['dept_code'] . ' Sem ' . $s['semester'] . ' · ' . $s['subject_code']) ?>">
                    <span class="roll"><?= e($s['roll_no']) ?></span>
                    <span class="nm"><?= e($s['student_name']) ?></span>
                  </td>
                <?php else: ?>
                  <td class="seat empty"><?= e(seat_label($r, $c)) ?></td>
                <?php endif; ?>
              <?php endfor; ?>
            </tr>
          <?php endfor; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
