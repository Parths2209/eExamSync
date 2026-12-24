<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
}

function valid_time(string $t): bool
{
    return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action   = post_str('action');
    $id       = post_int('id');
    $title    = post_str('title');
    $date     = post_str('exam_date');
    $start    = post_str('start_time');
    $end      = post_str('end_time');
    $subjects = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['subjects'] ?? [])))));

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM exams WHERE id = ?')->execute([$id]);
        flash('success', 'Exam deleted together with its seating plan.');
        redirect('exams.php');
    }

    if ($title === '' || strlen($title) > 150) {
        flash('error', 'Enter an exam title.');
    } elseif (!valid_date($date) || !valid_time($start) || !valid_time($end)) {
        flash('error', 'Enter a valid date, start time and end time.');
    } elseif ($end <= $start) {
        flash('error', 'The end time must be after the start time.');
    } elseif (!$subjects) {
        flash('error', 'Select at least one subject for this exam.');
    } else {
        $pdo->beginTransaction();
        try {
            if ($action === 'add') {
                $pdo->prepare('INSERT INTO exams (title, exam_date, start_time, end_time) VALUES (?, ?, ?, ?)')
                    ->execute([$title, $date, $start, $end]);
                $id = (int)$pdo->lastInsertId();
            } else {
                $pdo->prepare('UPDATE exams SET title = ?, exam_date = ?, start_time = ?, end_time = ? WHERE id = ?')
                    ->execute([$title, $date, $start, $end, $id]);
                $pdo->prepare('DELETE FROM exam_subjects WHERE exam_id = ?')->execute([$id]);
            }
            $ins = $pdo->prepare('INSERT INTO exam_subjects (exam_id, subject_id) VALUES (?, ?)');
            foreach ($subjects as $sid) {
                $ins->execute([$id, $sid]);
            }
            $pdo->commit();

            if ($action === 'update') {
                $seated = $pdo->prepare('SELECT COUNT(*) FROM seating WHERE exam_id = ?');
                $seated->execute([$id]);
                flash('success', 'Exam updated.' . ((int)$seated->fetchColumn() > 0
                    ? ' Its seating plan was made earlier – regenerate it so it matches the changes.' : ''));
            } else {
                flash('success', 'Exam added. You can now generate its seating.');
            }
        } catch (PDOException $ex) {
            $pdo->rollBack();
            flash('error', 'Could not save the exam (one of the selected subjects may no longer exist).');
        }
    }
    redirect('exams.php');
}

$editing = null;
$editingSubjects = [];
if (get_int('edit') > 0) {
    $editing = find_exam(get_int('edit'));
    if ($editing) {
        $st = $pdo->prepare('SELECT subject_id FROM exam_subjects WHERE exam_id = ?');
        $st->execute([$editing['id']]);
        $editingSubjects = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
}

$allSubjects = $pdo->query(
    'SELECT b.id, b.code, b.name, b.semester, d.code AS dept_code
       FROM subjects b JOIN departments d ON d.id = b.department_id
      ORDER BY d.code, b.semester, b.code'
)->fetchAll();

$exams = $pdo->query(
    "SELECT e.*,
            GROUP_CONCAT(b.code ORDER BY b.code SEPARATOR ', ') AS subject_codes,
            (SELECT COUNT(*) FROM seating st WHERE st.exam_id = e.id) AS seated
       FROM exams e
       LEFT JOIN exam_subjects es ON es.exam_id = e.id
       LEFT JOIN subjects b ON b.id = es.subject_id
      GROUP BY e.id
      ORDER BY e.exam_date DESC, e.start_time DESC"
)->fetchAll();

$pageTitle = 'Exams';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header"><?= $editing ? 'Edit exam' : 'Add exam' ?></div>
      <div class="card-body">
        <?php if (!$allSubjects): ?>
          <p class="text-muted mb-0">Add <a href="subjects.php">subjects</a> first.</p>
        <?php else: ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
          <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
          <div class="mb-3">
            <label class="form-label" for="title">Title</label>
            <input class="form-control" id="title" name="title" maxlength="150" placeholder="Mid-Semester Examination – Oct 2026" required
                   value="<?= e($editing['title'] ?? '') ?>">
          </div>
          <div class="row">
            <div class="col-12 col-md-5 mb-3">
              <label class="form-label" for="exam_date">Date</label>
              <input class="form-control" id="exam_date" name="exam_date" type="date" required
                     value="<?= e($editing['exam_date'] ?? '') ?>">
            </div>
            <div class="col-6 col-md-3 mb-3">
              <label class="form-label" for="start_time">Start</label>
              <input class="form-control" id="start_time" name="start_time" type="time" required
                     value="<?= e(isset($editing['start_time']) ? substr($editing['start_time'], 0, 5) : '10:00') ?>">
            </div>
            <div class="col-6 col-md-4 mb-3">
              <label class="form-label" for="end_time">End</label>
              <input class="form-control" id="end_time" name="end_time" type="time" required
                     value="<?= e(isset($editing['end_time']) ? substr($editing['end_time'], 0, 5) : '13:00') ?>">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label">Subjects written in this sitting</label>
            <div class="border rounded p-2" style="max-height:240px;overflow:auto">
              <?php foreach ($allSubjects as $b): ?>
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="subjects[]" id="sub<?= (int)$b['id'] ?>"
                         value="<?= (int)$b['id'] ?>" <?= in_array((int)$b['id'], $editingSubjects, true) ? 'checked' : '' ?>>
                  <label class="form-check-label" for="sub<?= (int)$b['id'] ?>">
                    <?= e($b['code']) ?> – <?= e($b['name']) ?>
                    <span class="text-muted">(<?= e($b['dept_code']) ?>, Sem <?= (int)$b['semester'] ?>)</span>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="form-text">Students of each subject's department and semester are seated automatically.</div>
          </div>
          <button class="btn btn-brand" type="submit"><?= $editing ? 'Save changes' : 'Add exam' ?></button>
          <?php if ($editing): ?><a class="btn btn-outline-secondary" href="exams.php">Cancel</a><?php endif; ?>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Exam</th><th>When</th><th>Subjects</th><th>Seating</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($exams as $x): ?>
            <tr>
              <td><?= e($x['title']) ?></td>
              <td class="text-nowrap"><?= e(fmt_date($x['exam_date'])) ?><br>
                <small class="text-muted"><?= e(fmt_time($x['start_time'])) ?> – <?= e(fmt_time($x['end_time'])) ?></small></td>
              <td><small><?= e($x['subject_codes'] ?? '') ?></small></td>
              <td>
                <?php if ((int)$x['seated'] > 0): ?>
                  <span class="badge text-bg-success"><?= (int)$x['seated'] ?> seated</span>
                <?php else: ?>
                  <span class="badge text-bg-secondary">Pending</span>
                <?php endif; ?>
              </td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-brand" href="generate.php?exam_id=<?= (int)$x['id'] ?>">Seating</a>
                <a class="btn btn-sm btn-outline-primary" href="exams.php?edit=<?= (int)$x['id'] ?>">Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete this exam and its seating plan?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$exams): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No exams yet.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
