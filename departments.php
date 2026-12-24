<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post_str('action');
    $id     = post_int('id');
    $code   = strtoupper(post_str('code'));
    $name   = post_str('name');

    try {
        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM departments WHERE id = ?')->execute([$id]);
            flash('success', 'Department deleted.');
        } elseif ($code === '' || $name === '' || strlen($code) > 10 || strlen($name) > 100) {
            flash('error', 'Enter a code (up to 10 characters) and a name.');
        } elseif ($action === 'add') {
            $pdo->prepare('INSERT INTO departments (code, name) VALUES (?, ?)')->execute([$code, $name]);
            flash('success', 'Department added.');
        } elseif ($action === 'update') {
            $pdo->prepare('UPDATE departments SET code = ?, name = ? WHERE id = ?')->execute([$code, $name, $id]);
            flash('success', 'Department updated.');
        }
    } catch (PDOException $ex) {
        if (is_duplicate_error($ex)) {
            flash('error', 'A department with this code already exists.');
        } elseif (is_fk_error($ex)) {
            flash('error', 'This department still has students or subjects, so it cannot be deleted.');
        } else {
            throw $ex;
        }
    }
    redirect('departments.php');
}

$editing = null;
if (get_int('edit') > 0) {
    $st = $pdo->prepare('SELECT * FROM departments WHERE id = ?');
    $st->execute([get_int('edit')]);
    $editing = $st->fetch() ?: null;
}

$rows = $pdo->query(
    'SELECT d.*,
            (SELECT COUNT(*) FROM students s WHERE s.department_id = d.id) AS students,
            (SELECT COUNT(*) FROM subjects b WHERE b.department_id = d.id) AS subjects
       FROM departments d ORDER BY d.name'
)->fetchAll();

$pageTitle = 'Departments';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= $editing ? 'Edit department' : 'Add department' ?></div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
          <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
          <div class="mb-3">
            <label class="form-label" for="code">Code</label>
            <input class="form-control" id="code" name="code" maxlength="10" placeholder="CSE" required
                   value="<?= e($editing['code'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label" for="name">Name</label>
            <input class="form-control" id="name" name="name" maxlength="100" placeholder="Computer Science and Engineering" required
                   value="<?= e($editing['name'] ?? '') ?>">
          </div>
          <button class="btn btn-brand" type="submit"><?= $editing ? 'Save changes' : 'Add department' ?></button>
          <?php if ($editing): ?><a class="btn btn-outline-secondary" href="departments.php">Cancel</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Code</th><th>Name</th><th>Students</th><th>Subjects</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><strong><?= e($r['code']) ?></strong></td>
              <td><?= e($r['name']) ?></td>
              <td><?= (int)$r['students'] ?></td>
              <td><?= (int)$r['subjects'] ?></td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="departments.php?edit=<?= (int)$r['id'] ?>">Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete this department?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No departments yet.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
