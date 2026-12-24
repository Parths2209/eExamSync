<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action');
    $id     = post_int('id');
    $dept   = post_int('department_id');
    $sem    = post_int('semester');
    $code   = strtoupper(post_str('code'));
    $name   = post_str('name');

    try {
        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM subjects WHERE id = ?')->execute([$id]);
            flash('success', 'Subject deleted.');
        } elseif ($dept < 1 || $sem < 1 || $sem > 12 || $code === '' || $name === ''
                  || strlen($code) > 20 || strlen($name) > 120) {
            flash('error', 'Choose a department and semester (1-12), then enter a subject code and name.');
        } elseif ($action === 'add') {
            $pdo->prepare('INSERT INTO subjects (department_id, semester, code, name) VALUES (?, ?, ?, ?)')
                ->execute([$dept, $sem, $code, $name]);
            flash('success', 'Subject added.');
        } elseif ($action === 'update') {
            $pdo->prepare('UPDATE subjects SET department_id = ?, semester = ?, code = ?, name = ? WHERE id = ?')
                ->execute([$dept, $sem, $code, $name, $id]);
            flash('success', 'Subject updated.');
        }
    } catch (PDOException $ex) {
        if (is_duplicate_error($ex)) {
            flash('error', 'A subject with this code already exists.');
        } elseif (is_fk_error($ex)) {
            flash('error', 'This subject is used by an exam, so it cannot be deleted. Remove it from the exam first.');
        } else {
            throw $ex;
        }
    }
    redirect('subjects.php');
}

$editing = null;
if (get_int('edit') > 0) {
    $st = $pdo->prepare('SELECT * FROM subjects WHERE id = ?');
    $st->execute([get_int('edit')]);
    $editing = $st->fetch() ?: null;
}

$departments = all_departments();
$filterDept  = get_int('dept');

$sql = 'SELECT b.*, d.code AS dept_code FROM subjects b JOIN departments d ON d.id = b.department_id';
$params = [];
if ($filterDept > 0) {
    $sql .= ' WHERE b.department_id = ?';
    $params[] = $filterDept;
}
$sql .= ' ORDER BY d.code, b.semester, b.code';
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$pageTitle = 'Subjects';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= $editing ? 'Edit subject' : 'Add subject' ?></div>
      <div class="card-body">
        <?php if (!$departments): ?>
          <p class="text-muted mb-0">Add a <a href="departments.php">department</a> first.</p>
        <?php else: ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
          <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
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
          <div class="mb-3">
            <label class="form-label" for="code">Subject code</label>
            <input class="form-control" id="code" name="code" maxlength="20" placeholder="CS501" required
                   value="<?= e($editing['code'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label" for="name">Subject name</label>
            <input class="form-control" id="name" name="name" maxlength="120" placeholder="Operating Systems" required
                   value="<?= e($editing['name'] ?? '') ?>">
          </div>
          <button class="btn btn-brand" type="submit"><?= $editing ? 'Save changes' : 'Add subject' ?></button>
          <?php if ($editing): ?><a class="btn btn-outline-secondary" href="subjects.php">Cancel</a><?php endif; ?>
        </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <form method="get" class="mb-3 d-flex gap-2">
      <select class="form-select w-auto" name="dept" onchange="this.form.submit()">
        <option value="0">All departments</option>
        <?php foreach ($departments as $d): ?>
          <option value="<?= (int)$d['id'] ?>" <?= $filterDept === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['code']) ?></option>
        <?php endforeach; ?>
      </select>
    </form>
    <div class="card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Code</th><th>Subject</th><th>Dept</th><th>Sem</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><strong><?= e($r['code']) ?></strong></td>
              <td><?= e($r['name']) ?></td>
              <td><?= e($r['dept_code']) ?></td>
              <td><?= (int)$r['semester'] ?></td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="subjects.php?edit=<?= (int)$r['id'] ?>">Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete this subject?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No subjects yet.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
