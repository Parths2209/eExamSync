<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

/** Import students from an uploaded CSV: roll_no,name,department_code,semester */
function import_students_csv(PDO $pdo, array $file): void
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        flash('error', 'Choose a CSV file to upload.');
        return;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        flash('error', 'The file is larger than 2 MB. Split it into smaller files.');
        return;
    }
    if (strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION)) !== 'csv') {
        flash('error', 'Only .csv files can be imported.');
        return;
    }
    $fh = fopen($file['tmp_name'], 'rb');
    if ($fh === false) {
        flash('error', 'The uploaded file could not be read.');
        return;
    }

    $header = fgetcsv($fh);
    if (!$header) {
        fclose($fh);
        flash('error', 'The file is empty.');
        return;
    }
    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);   // Excel BOM
    $header = array_map(fn($h) => strtolower(trim((string)$h)), $header);
    $col = [];
    foreach (['roll_no', 'name', 'department_code', 'semester'] as $need) {
        $i = array_search($need, $header, true);
        if ($i === false) {
            fclose($fh);
            flash('error', 'The first row must contain the headings: roll_no, name, department_code, semester.');
            return;
        }
        $col[$need] = $i;
    }

    $deptIds = [];
    foreach ($pdo->query('SELECT id, code FROM departments') as $d) {
        $deptIds[strtoupper($d['code'])] = (int)$d['id'];
    }

    $ins = $pdo->prepare('INSERT IGNORE INTO students (roll_no, name, department_id, semester) VALUES (?, ?, ?, ?)');
    $added = $skipped = $bad = 0;
    $problems = [];
    $line = 1;

    $pdo->beginTransaction();
    while (($row = fgetcsv($fh)) !== false) {
        $line++;
        if (count($row) === 1 && trim((string)$row[0]) === '') {
            continue;   // blank line
        }
        $roll = trim((string)($row[$col['roll_no']] ?? ''));
        $name = trim((string)($row[$col['name']] ?? ''));
        $dept = strtoupper(trim((string)($row[$col['department_code']] ?? '')));
        $sem  = (int)($row[$col['semester']] ?? 0);

        if ($roll === '' || strlen($roll) > 30 || $name === '' || strlen($name) > 100 || $sem < 1 || $sem > 12) {
            $bad++;
            $problems[] = "line $line: missing or invalid value";
        } elseif (!isset($deptIds[$dept])) {
            $bad++;
            $problems[] = "line $line: unknown department \"$dept\"";
        } else {
            $ins->execute([$roll, $name, $deptIds[$dept], $sem]);
            $ins->rowCount() > 0 ? $added++ : $skipped++;
        }
    }
    $pdo->commit();
    fclose($fh);

    $msg = "Import finished: $added added, $skipped skipped (roll number already exists), $bad rejected.";
    if ($problems) {
        $msg .= ' First problems: ' . implode('; ', array_slice($problems, 0, 5)) . '.';
    }
    flash($bad > 0 ? 'warning' : 'success', $msg);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action');
    $id     = post_int('id');
    $roll   = post_str('roll_no');
    $name   = post_str('name');
    $dept   = post_int('department_id');
    $sem    = post_int('semester');

    try {
        if ($action === 'import') {
            import_students_csv($pdo, $_FILES['csv'] ?? []);
        } elseif ($action === 'reset_pw') {
            // Remove the registered account; the student signs in with their DOB again (or re-registers).
            $pdo->prepare('DELETE FROM user_accounts WHERE student_id = ?')->execute([$id]);
            flash('success', 'Password reset. The student can sign in with their date of birth (YYYY-MM-DD).');
        } elseif ($action === 'delete') {
            $pdo->prepare('DELETE FROM students WHERE id = ?')->execute([$id]);
            flash('success', 'Student deleted.');
        } elseif ($roll === '' || $name === '' || $dept < 1 || $sem < 1 || $sem > 12
                  || strlen($roll) > 30 || strlen($name) > 100) {
            flash('error', 'Enter roll number, name, department and a semester between 1 and 12.');
        } elseif ($action === 'add') {
            $pdo->prepare('INSERT INTO students (roll_no, name, department_id, semester) VALUES (?, ?, ?, ?)')
                ->execute([$roll, $name, $dept, $sem]);
            flash('success', 'Student added.');
        } elseif ($action === 'update') {
            $pdo->prepare('UPDATE students SET roll_no = ?, name = ?, department_id = ?, semester = ? WHERE id = ?')
                ->execute([$roll, $name, $dept, $sem, $id]);
            flash('success', 'Student updated.');
        }
    } catch (PDOException $ex) {
        if (is_duplicate_error($ex)) {
            flash('error', 'A student with this roll number already exists.');
        } else {
            throw $ex;
        }
    }
    redirect('students.php');
}

$editing = null;
if (get_int('edit') > 0) {
    $st = $pdo->prepare('SELECT * FROM students WHERE id = ?');
    $st->execute([get_int('edit')]);
    $editing = $st->fetch() ?: null;
}

$departments = all_departments();
$fDept = get_int('dept');
$fSem  = get_int('sem');
$fQ    = trim((string)($_GET['q'] ?? ''));
$page  = max(1, get_int('page'));

$where = [];
$params = [];
if ($fDept > 0) { $where[] = 's.department_id = ?'; $params[] = $fDept; }
if ($fSem > 0)  { $where[] = 's.semester = ?';      $params[] = $fSem; }
if ($fQ !== '') {
    $where[] = '(s.roll_no LIKE ? OR s.name LIKE ?)';
    $like = '%' . addcslashes($fQ, '%_\\') . '%';
    $params[] = $like;
    $params[] = $like;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare('SELECT COUNT(*) FROM students s' . $whereSql);
$st->execute($params);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / PAGE_SIZE));
$page  = min($page, $pages);

$st = $pdo->prepare(
    'SELECT s.*, d.code AS dept_code FROM students s JOIN departments d ON d.id = s.department_id'
    . $whereSql . ' ORDER BY s.roll_no LIMIT ' . PAGE_SIZE . ' OFFSET ' . (($page - 1) * PAGE_SIZE)
);
$st->execute($params);
$rows = $st->fetchAll();

$query = http_build_query(array_filter(['dept' => $fDept, 'sem' => $fSem, 'q' => $fQ]));

$pageTitle = 'Students';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card mb-4">
      <div class="card-header"><?= $editing ? 'Edit student' : 'Add student' ?></div>
      <div class="card-body">
        <?php if (!$departments): ?>
          <p class="text-muted mb-0">Add a <a href="departments.php">department</a> first.</p>
        <?php else: ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
          <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
          <div class="mb-3">
            <label class="form-label" for="roll_no">Roll number</label>
            <input class="form-control" id="roll_no" name="roll_no" maxlength="30" required
                   value="<?= e($editing['roll_no'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label" for="name">Name</label>
            <input class="form-control" id="name" name="name" maxlength="100" required
                   value="<?= e($editing['name'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label" for="department_id">Department</label>
            <select class="form-select" id="department_id" name="department_id" required>
              <option value="">Select…</option>
              <?php foreach ($departments as $d): ?>
                <option value="<?= (int)$d['id'] ?>" <?= (int)($editing['department_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>>
                  <?= e($d['code']) ?> – <?= e($d['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label" for="semester">Semester</label>
            <input class="form-control" id="semester" name="semester" type="number" min="1" max="12" required
                   value="<?= e((string)($editing['semester'] ?? '')) ?>">
          </div>
          <button class="btn btn-brand" type="submit"><?= $editing ? 'Save changes' : 'Add student' ?></button>
          <?php if ($editing): ?><a class="btn btn-outline-secondary" href="students.php">Cancel</a><?php endif; ?>
        </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Import from CSV</div>
      <div class="card-body">
        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="import">
          <input class="form-control mb-2" type="file" name="csv" accept=".csv" required>
          <div class="form-text mb-3">
            Headings: <code>roll_no, name, department_code, semester</code>. Existing roll numbers are skipped.
            See <code>sample/students_sample.csv</code>.
          </div>
          <button class="btn btn-outline-primary" type="submit">Upload and import</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <form method="get" class="row g-2 mb-3">
      <div class="col-sm-4">
        <input class="form-control" name="q" placeholder="Search PRN No. or name" value="<?= e($fQ) ?>">
      </div>
      <div class="col-sm-3">
        <select class="form-select" name="dept">
          <option value="0">All departments</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= (int)$d['id'] ?>" <?= $fDept === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['code']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-2">
        <input class="form-control" name="sem" type="number" min="1" max="12" placeholder="Sem" value="<?= $fSem > 0 ? $fSem : '' ?>">
      </div>
      <div class="col-sm-3">
        <button class="btn btn-outline-secondary" type="submit">Filter</button>
        <a class="btn btn-link" href="students.php">Reset</a>
      </div>
    </form>

    <div class="card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>PRN No.</th><th>Name</th><th>Dept</th><th>Sem</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><strong><?= e($r['roll_no']) ?></strong></td>
              <td><?= e($r['name']) ?></td>
              <td><?= e($r['dept_code']) ?></td>
              <td><?= (int)$r['semester'] ?></td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="students.php?edit=<?= (int)$r['id'] ?>">Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Reset the password of this student?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="reset_pw">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-outline-secondary" type="submit">Reset password</button>
                </form>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete this student?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No students found.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
      <div class="card-footer d-flex justify-content-between align-items-center">
        <small class="text-muted"><?= number_format($total) ?> student<?= $total === 1 ? '' : 's' ?></small>
        <?php if ($pages > 1): ?>
          <div class="btn-group btn-group-sm">
            <?php if ($page > 1): ?>
              <a class="btn btn-outline-secondary" href="?<?= e($query) ?>&page=<?= $page - 1 ?>">Previous</a>
            <?php endif; ?>
            <span class="btn btn-outline-secondary disabled">Page <?= $page ?> of <?= $pages ?></span>
            <?php if ($page < $pages): ?>
              <a class="btn btn-outline-secondary" href="?<?= e($query) ?>&page=<?= $page + 1 ?>">Next</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>