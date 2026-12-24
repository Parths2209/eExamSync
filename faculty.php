<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = post_str('action');
    $id     = post_int('id');
    $empId  = post_str('emp_id');
    $name   = post_str('name');
    $dob    = post_str('dob');

    try {
        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM faculty WHERE id = ?')
                ->execute([$id]);

            flash('success', 'Faculty member deleted.');
        } elseif ($action === 'reset_pw') {
            $st = $pdo->prepare(
                'SELECT id, faculty_uid, full_name, is_active
                 FROM faculty WHERE id = ?'
            );
            $st->execute([$id]);
            $faculty = $st->fetch();

            if (!$faculty) {
                flash('error', 'Faculty member not found.');
            } else {
                // Reset the account to the faculty member's DOB.
                $st = $pdo->prepare(
                    'SELECT dob FROM faculty WHERE id = ?'
                );
                $st->execute([$id]);
                $savedDob = (string)$st->fetchColumn();

                if ($savedDob === '') {
                    flash('error', 'Set this faculty member’s DOB before resetting the password.');
                } else {
                    $hash = password_hash($savedDob, PASSWORD_DEFAULT);

                    $st = $pdo->prepare(
                        "UPDATE user_accounts
                         SET password_hash = ?
                         WHERE faculty_id = ? AND role = 'faculty'"
                    );
                    $st->execute([$hash, $id]);

                    flash('success', 'Faculty password reset to their DOB (YYYY-MM-DD).');
                }
            }
        } elseif (
            $empId === '' ||
            $name === '' ||
            strlen($empId) > 30 ||
            strlen($name) > 100
        ) {
            flash('error', 'Enter a Faculty ID (up to 30 characters) and a name.');
        } elseif (
            $dob !== '' &&
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)
        ) {
            flash('error', 'Enter DOB in YYYY-MM-DD format.');
        } else {
            if ($action === 'add') {
                $st = $pdo->prepare(
                    'INSERT INTO faculty
                     (faculty_uid, full_name, dob, is_active)
                     VALUES (?, ?, ?, 1)'
                );
                $st->execute([
                    $empId,
                    $name,
                    $dob !== '' ? $dob : null
                ]);

                flash('success', 'Faculty member added.');
            } elseif ($action === 'update') {
                $st = $pdo->prepare(
                    'UPDATE faculty
                     SET faculty_uid = ?, full_name = ?, dob = ?
                     WHERE id = ?'
                );
                $st->execute([
                    $empId,
                    $name,
                    $dob !== '' ? $dob : null,
                    $id
                ]);

                flash('success', 'Faculty member updated.');
            }
        }
    } catch (PDOException $ex) {
        if (is_duplicate_error($ex)) {
            flash('error', 'A faculty member with this Faculty ID already exists.');
        } else {
            throw $ex;
        }
    }

    redirect('faculty.php');
}

$editing = null;

if (get_int('edit') > 0) {
    $st = $pdo->prepare('SELECT * FROM faculty WHERE id = ?');
    $st->execute([get_int('edit')]);
    $editing = $st->fetch() ?: null;
}

$rows = $pdo->query(
    "SELECT f.*,
        (SELECT COUNT(*)
         FROM classroom_faculty cf
         WHERE cf.faculty_id = f.id) AS duties
     FROM faculty f
     ORDER BY f.full_name"
)->fetchAll();

$pageTitle = 'Faculty';
require __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <?= $editing ? 'Edit faculty member' : 'Add faculty member' ?>
            </div>

            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>

                    <input type="hidden" name="action"
                           value="<?= $editing ? 'update' : 'add' ?>">

                    <input type="hidden" name="id"
                           value="<?= (int)($editing['id'] ?? 0) ?>">

                    <div class="mb-3">
                        <label class="form-label" for="emp_id">Faculty ID</label>
                        <input class="form-control" id="emp_id" name="emp_id"
                               maxlength="30" required
                               value="<?= e($editing['faculty_uid'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="name">Full Name</label>
                        <input class="form-control" id="name" name="name"
                               maxlength="100" required
                               value="<?= e($editing['full_name'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="dob">Date of Birth</label>
                        <input class="form-control" type="date" id="dob"
                               name="dob"
                               value="<?= e($editing['dob'] ?? '') ?>">
                        <div class="form-text">
                            DOB is used as the initial password.
                        </div>
                    </div>

                    <button class="btn btn-brand" type="submit">
                        <?= $editing ? 'Save Changes' : 'Add Faculty Member' ?>
                    </button>

                    <?php if ($editing): ?>
                        <a class="btn btn-outline-secondary" href="faculty.php">
                            Cancel
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Faculty ID</th>
                            <th>Full Name</th>
                            <th>DOB Set</th>
                            <th>Duties</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <strong><?= e($r['faculty_uid']) ?></strong>
                            </td>

                            <td><?= e($r['full_name']) ?></td>

                            <td>
                                <?= !empty($r['dob']) ? 'Yes' : 'No' ?>
                            </td>

                            <td><?= (int)$r['duties'] ?></td>

                            <td>
                                <?php if ((int)$r['is_active'] === 1): ?>
                                    <span class="badge text-bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>

                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary"
                                   href="faculty.php?edit=<?= (int)$r['id'] ?>">
                                    Edit
                                </a>

                                <form method="post" class="d-inline"
                                      onsubmit="return confirm('Reset this faculty member’s password to their DOB?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="reset_pw">
                                    <input type="hidden" name="id"
                                           value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-sm btn-outline-secondary"
                                            type="submit">
                                        Reset Password
                                    </button>
                                </form>

                                <form method="post" class="d-inline"
                                      onsubmit="return confirm('Delete this faculty member?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id"
                                           value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"
                                            type="submit">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No faculty members yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
