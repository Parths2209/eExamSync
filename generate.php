<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/allocator.php';
require_login();

$pdo    = db();
$examId = get_int('exam_id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $examId  = post_int('exam_id');
    $roomIds = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['rooms'] ?? [])))));
    $alt     = post_str('alternate') === '1';
    $exam    = find_exam($examId);
    $back    = 'generate.php?exam_id=' . $examId;

    if (!$exam) {
        flash('error', 'Choose an exam.');
        redirect('generate.php');
    }
    if (!$roomIds) {
        flash('error', 'Select at least one classroom.');
        redirect($back);
    }

    // Load selected rooms in room-number order.
    $in = implode(',', array_fill(0, count($roomIds), '?'));
    $st = $pdo->prepare("SELECT id, room_no, seat_rows, seat_cols FROM classrooms WHERE id IN ($in) ORDER BY room_no");
    $st->execute($roomIds);
    $rooms = $st->fetchAll();

    // A room cannot host two exams at overlapping times on the same day.
    $st = $pdo->prepare(
        "SELECT DISTINCT c.room_no, e.title
           FROM seating sg
           JOIN exams e      ON e.id = sg.exam_id
           JOIN classrooms c ON c.id = sg.classroom_id
          WHERE sg.exam_id <> ? AND e.exam_date = ? AND e.start_time < ? AND e.end_time > ?
            AND sg.classroom_id IN ($in)"
    );
    $st->execute(array_merge([$examId, $exam['exam_date'], $exam['end_time'], $exam['start_time']], $roomIds));
    $clashes = $st->fetchAll();
    if ($clashes) {
        $list = implode('; ', array_map(fn($c) => 'Room ' . $c['room_no'] . ' (' . $c['title'] . ')', $clashes));
        flash('error', 'These rooms are already used by another exam at the same time: ' . $list . '.');
        redirect($back);
    }

    $students = eligible_students($examId);
    if (!$students) {
        flash('error', 'No students match the subjects of this exam. Check the exam subjects and the student list.');
        redirect($back);
    }

    $groups = [];
    foreach ($students as $s) {
        $groups[$s['department_id'] . '-' . $s['semester']][] = $s;
    }

    $result = allocate_seating($groups, $rooms, $alt);
    if ($result['unplaced'] > 0) {
        flash('error', sprintf(
            'Not enough seats: %d students need seating but the selected rooms offer %d%s. Select more rooms%s.',
            count($students),
            $result['capacity'],
            $alt ? ' (alternate-column mode halves the capacity)' : '',
            $alt ? ' or switch alternate-column mode off' : ''
        ));
        redirect($back);
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM seating WHERE exam_id = ?')->execute([$examId]);
        $ins = $pdo->prepare(
            'INSERT INTO seating (exam_id, student_id, subject_id, classroom_id, seat_row, seat_col) VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($result['placements'] as $p) {
            $ins->execute([$examId, $p['student_id'], $p['subject_id'], $p['classroom_id'], $p['seat_row'], $p['seat_col']]);
        }
        $pdo->commit();
    } catch (PDOException $ex) {
        $pdo->rollBack();
        flash('error', 'The seating plan could not be saved, nothing was changed. (' . $ex->getMessage() . ')');
        redirect($back);
    }

    $msg = count($students) . ' students seated in ' . count($rooms) . ' room(s).';
    if ($result['conflicts'] > 0) {
        $msg .= ' ' . $result['conflicts'] . ' pair(s) of students from the same class are side by side or '
              . 'front-to-back because too few other classes were available to separate them.';
    }
    flash($result['conflicts'] > 0 ? 'warning' : 'success', $msg);
    redirect('seating_chart.php?exam_id=' . $examId);
}

$exams    = all_exams();
$exam     = $examId > 0 ? find_exam($examId) : null;
$classrooms = $pdo->query('SELECT * FROM classrooms ORDER BY room_no')->fetchAll();

$eligible = $exam ? count(eligible_students((int)$exam['id'])) : 0;
$already  = 0;
if ($exam) {
    $st = $pdo->prepare('SELECT COUNT(*) FROM seating WHERE exam_id = ?');
    $st->execute([$exam['id']]);
    $already = (int)$st->fetchColumn();
}

$pageTitle = 'Generate Seating';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">1. Choose the exam</div>
      <div class="card-body">
        <form method="get">
          <select class="form-select" name="exam_id" onchange="this.form.submit()">
            <option value="0">Select an exam…</option>
            <?php foreach ($exams as $x): ?>
              <option value="<?= (int)$x['id'] ?>" <?= $examId === (int)$x['id'] ? 'selected' : '' ?>>
                <?= e($x['title']) ?> · <?= e(fmt_date($x['exam_date'])) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
        <?php if ($exam): ?>
          <hr>
          <dl class="row mb-0">
            <dt class="col-5">Date</dt><dd class="col-7"><?= e(fmt_date($exam['exam_date'])) ?></dd>
            <dt class="col-5">Time</dt><dd class="col-7"><?= e(fmt_time($exam['start_time'])) ?> – <?= e(fmt_time($exam['end_time'])) ?></dd>
            <dt class="col-5">Students to seat</dt><dd class="col-7"><strong><?= number_format($eligible) ?></strong></dd>
          </dl>
          <?php if ($already > 0): ?>
            <div class="alert alert-warning mt-3 mb-0 py-2">
              A plan with <?= number_format($already) ?> seated students already exists. Generating again replaces it.
              <a href="seating_chart.php?exam_id=<?= (int)$exam['id'] ?>">View it</a>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <?php if ($exam): ?>
    <form method="post" class="card">
      <div class="card-header">2. Choose classrooms and generate</div>
      <div class="card-body">
        <?= csrf_field() ?>
        <input type="hidden" name="exam_id" value="<?= (int)$exam['id'] ?>">

        <?php if (!$classrooms): ?>
          <p class="text-muted mb-0">Add <a href="classrooms.php">classrooms</a> first.</p>
        <?php else: ?>
          <div class="table-responsive mb-3">
            <table class="table table-sm align-middle">
              <thead><tr><th></th><th>Room</th><th>Building</th><th>Layout</th><th>Seats</th></tr></thead>
              <tbody>
              <?php foreach ($classrooms as $c): $cap = (int)$c['seat_rows'] * (int)$c['seat_cols']; ?>
                <tr>
                  <td><input class="form-check-input room-check" type="checkbox" name="rooms[]" value="<?= (int)$c['id'] ?>"
                             data-rows="<?= (int)$c['seat_rows'] ?>" data-cols="<?= (int)$c['seat_cols'] ?>"
                             id="room<?= (int)$c['id'] ?>"></td>
                  <td><label for="room<?= (int)$c['id'] ?>"><strong><?= e($c['room_no']) ?></strong></label></td>
                  <td><?= e($c['building']) ?></td>
                  <td><?= (int)$c['seat_rows'] ?> × <?= (int)$c['seat_cols'] ?></td>
                  <td><?= $cap ?></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="alternate" value="1" id="alternate">
            <label class="form-check-label" for="alternate">
              Alternate columns only (leave every second column empty for extra spacing)
            </label>
          </div>

          <div class="alert alert-info py-2" id="capacityNote" data-need="<?= $eligible ?>">
            Selected capacity: <strong id="capNow">0</strong> seats for <strong><?= number_format($eligible) ?></strong> students.
          </div>

          <button class="btn btn-brand" type="submit"
                  <?= $already > 0 ? "onclick=\"return confirm('Replace the existing seating plan for this exam?')\"" : '' ?>>
            Generate seating arrangement
          </button>
        <?php endif; ?>
      </div>
    </form>
    <?php else: ?>
      <div class="card"><div class="card-body text-muted">Select an exam to continue.</div></div>
    <?php endif; ?>
  </div>
</div>

<script>
(function () {
  var boxes = document.querySelectorAll('.room-check');
  var alt = document.getElementById('alternate');
  var out = document.getElementById('capNow');
  var note = document.getElementById('capacityNote');
  if (!out) return;
  function update() {
    var total = 0;
    boxes.forEach(function (b) {
      if (!b.checked) return;
      var rows = parseInt(b.dataset.rows, 10), cols = parseInt(b.dataset.cols, 10);
      total += alt.checked ? rows * Math.ceil(cols / 2) : rows * cols;   // columns 1,3,5... in alternate mode
    });
    out.textContent = total;
    var need = parseInt(note.dataset.need, 10);
    note.className = 'alert py-2 ' + (total >= need ? 'alert-success' : 'alert-info');
  }
  boxes.forEach(function (b) { b.addEventListener('change', update); });
  alt.addEventListener('change', update);
  update();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
