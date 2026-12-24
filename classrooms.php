<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action   = post_str('action');
    $id       = post_int('id');
    $roomNo   = strtoupper(post_str('room_no'));
    $building = post_str('building');
    $rowsN    = post_int('seat_rows');
    $colsN    = post_int('seat_cols');

    try {
        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM classrooms WHERE id = ?')->execute([$id]);
            flash('success', 'Classroom deleted.');
        } elseif ($roomNo === '' || strlen($roomNo) > 20 || strlen($building) > 60) {
            flash('error', 'Enter a room number (up to 20 characters).');
        } elseif ($rowsN < 1 || $rowsN > MAX_ROOM_ROWS || $colsN < 1 || $colsN > MAX_ROOM_COLS) {
            flash('error', 'Rows must be 1-' . MAX_ROOM_ROWS . ' and columns 1-' . MAX_ROOM_COLS . '.');
        } elseif ($action === 'add') {
            $pdo->prepare('INSERT INTO classrooms (room_no, building, seat_rows, seat_cols) VALUES (?, ?, ?, ?)')
                ->execute([$roomNo, $building, $rowsN, $colsN]);
            flash('success', 'Classroom added.');
        } elseif ($action === 'update') {
            // Do not shrink a room below seats that existing plans already use.
            $chk = $pdo->prepare('SELECT COUNT(*) FROM seating WHERE classroom_id = ? AND (seat_row > ? OR seat_col > ?)');
            $chk->execute([$id, $rowsN, $colsN]);
            if ((int)$chk->fetchColumn() > 0) {
                flash('error', 'Some seating plans already use seats outside this smaller layout. '
                    . 'Delete or regenerate those plans first.');
            } else {
                $pdo->prepare('UPDATE classrooms SET room_no = ?, building = ?, seat_rows = ?, seat_cols = ? WHERE id = ?')
                    ->execute([$roomNo, $building, $rowsN, $colsN, $id]);
                flash('success', 'Classroom updated.');
            }
        }
    } catch (PDOException $ex) {
        if (is_duplicate_error($ex)) {
            flash('error', 'A classroom with this room number already exists.');
        } elseif (is_fk_error($ex)) {
            flash('error', 'This classroom has seating plans attached, so it cannot be deleted.');
        } else {
            throw $ex;
        }
    }
    redirect('classrooms.php');
}

$editing = null;
if (get_int('edit') > 0) {
    $st = $pdo->prepare('SELECT * FROM classrooms WHERE id = ?');
    $st->execute([get_int('edit')]);
    $editing = $st->fetch() ?: null;
}

$rows = $pdo->query('SELECT * FROM classrooms ORDER BY room_no')->fetchAll();
$totalSeats = 0;
foreach ($rows as $r) {
    $totalSeats += (int)$r['seat_rows'] * (int)$r['seat_cols'];
}

$pageTitle = 'Classrooms';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header"><?= $editing ? 'Edit classroom' : 'Add classroom' ?></div>
      <div class="card-body">
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="<?= $editing ? 'update' : 'add' ?>">
          <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">
          <div class="mb-3">
            <label class="form-label" for="room_no">Room number</label>
            <input class="form-control" id="room_no" name="room_no" maxlength="20" placeholder="101" required
                   value="<?= e($editing['room_no'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label" for="building">Building / block (optional)</label>
            <input class="form-control" id="building" name="building" maxlength="60" placeholder="Main Block"
                   value="<?= e($editing['building'] ?? '') ?>">
          </div>
          <div class="row">
            <div class="col mb-3">
              <label class="form-label" for="seat_rows">Rows</label>
              <input class="form-control" id="seat_rows" name="seat_rows" type="number" min="1" max="<?= MAX_ROOM_ROWS ?>" required
                     value="<?= e((string)($editing['seat_rows'] ?? '')) ?>">
            </div>
            <div class="col mb-3">
              <label class="form-label" for="seat_cols">Columns</label>
              <input class="form-control" id="seat_cols" name="seat_cols" type="number" min="1" max="<?= MAX_ROOM_COLS ?>" required
                     value="<?= e((string)($editing['seat_cols'] ?? '')) ?>">
            </div>
          </div>
          <p class="form-text">Capacity = rows × columns. Rows are labelled A, B, C… from the front; columns 1, 2, 3… from the left.</p>
          <button class="btn btn-brand" type="submit"><?= $editing ? 'Save changes' : 'Add classroom' ?></button>
          <?php if ($editing): ?><a class="btn btn-outline-secondary" href="classrooms.php">Cancel</a><?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Room</th><th>Building</th><th>Layout</th><th>Capacity</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td><strong><?= e($r['room_no']) ?></strong></td>
              <td><?= e($r['building']) ?></td>
              <td><?= (int)$r['seat_rows'] ?> rows × <?= (int)$r['seat_cols'] ?> cols</td>
              <td><?= (int)$r['seat_rows'] * (int)$r['seat_cols'] ?></td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="classrooms.php?edit=<?= (int)$r['id'] ?>">Edit</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Delete this classroom?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rows): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No classrooms yet.</td></tr>
          <?php endif; ?>
          </tbody>
          <?php if ($rows): ?>
          <tfoot><tr><th colspan="3" class="text-end">Total seats</th><th colspan="2"><?= number_format($totalSeats) ?></th></tr></tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
