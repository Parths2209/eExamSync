<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();
$stats = [
    'Students'    => (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn(),
    'Departments' => (int)$pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn(),
    'Subjects'    => (int)$pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
    'Classrooms'  => (int)$pdo->query('SELECT COUNT(*) FROM classrooms')->fetchColumn(),
    'Total seats' => (int)$pdo->query('SELECT COALESCE(SUM(seat_rows * seat_cols), 0) FROM classrooms')->fetchColumn(),
    'Exams'       => (int)$pdo->query('SELECT COUNT(*) FROM exams')->fetchColumn(),
];

$upcoming = $pdo->query(
    'SELECT e.id, e.title, e.exam_date, e.start_time, e.end_time,
            (SELECT COUNT(*) FROM seating st WHERE st.exam_id = e.id) AS seated
       FROM exams e
      WHERE e.exam_date >= CURDATE()
      ORDER BY e.exam_date, e.start_time
      LIMIT 8'
)->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3 mb-4">
  <?php foreach ($stats as $label => $value): ?>
    <div class="col-6 col-md-4 col-xl-2">
      <div class="card stat-card h-100">
        <div class="card-body">
          <div class="stat-value"><?= number_format($value) ?></div>
          <div class="stat-label"><?= e($label) ?></div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Upcoming exams</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead><tr><th>Exam</th><th>Date</th><th>Time</th><th>Seating</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($upcoming as $x): ?>
            <tr>
              <td><?= e($x['title']) ?></td>
              <td><?= e(fmt_date($x['exam_date'])) ?></td>
              <td><?= e(fmt_time($x['start_time'])) ?> – <?= e(fmt_time($x['end_time'])) ?></td>
              <td>
                <?php if ((int)$x['seated'] > 0): ?>
                  <span class="badge text-bg-success"><?= (int)$x['seated'] ?> seated</span>
                <?php else: ?>
                  <span class="badge text-bg-warning">Not generated</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <?php if ((int)$x['seated'] > 0): ?>
                  <a class="btn btn-sm btn-outline-primary" href="seating_chart.php?exam_id=<?= (int)$x['id'] ?>">View chart</a>
                <?php else: ?>
                  <a class="btn btn-sm btn-brand" href="generate.php?exam_id=<?= (int)$x['id'] ?>">Generate</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$upcoming): ?>
            <tr><td colspan="5" class="text-center text-muted py-4">No upcoming exams. <a href="exams.php">Add one</a>.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">How to prepare a seating plan</div>
      <ol class="list-group list-group-numbered list-group-flush">
        <li class="list-group-item"><a href="departments.php">Departments</a> and <a href="subjects.php">subjects</a></li>
        <li class="list-group-item"><a href="students.php">Students</a> (add or import a CSV)</li>
        <li class="list-group-item"><a href="classrooms.php">Classrooms</a> with rows and columns</li>
        <li class="list-group-item"><a href="exams.php">Exam</a> with its date, time and subjects</li>
        <li class="list-group-item"><a href="generate.php">Generate seating</a></li>
        <li class="list-group-item"><a href="seating_chart.php">View chart</a> and print reports</li>
      </ol>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
