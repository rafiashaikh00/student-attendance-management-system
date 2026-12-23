<?php
require_once 'auth.php';
require_login(['admin', 'teacher']);

// Delete student (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    csrf_check();
    $did = (int)$_POST['delete_id'];
    if (can_access_student($conn, $did)) {
        run($conn, "DELETE FROM students WHERE id=?", "i", [$did]);
        header("Location: students.php?msg=deleted");
    } else {
        header("Location: students.php?msg=invalid");
    }
    exit;
}

$search = trim($_GET['search'] ?? '');
$tf = (int)($_GET['teacher'] ?? 0);

$sql = "SELECT s.*, t.name AS teacher_name,
          (SELECT COUNT(*) FROM attendance a WHERE a.student_id=s.id AND a.status IN ('Present','Late')) AS att,
          (SELECT COUNT(*) FROM attendance a WHERE a.student_id=s.id AND a.status IN ('Present','Late','Absent')) AS tot
        FROM students s LEFT JOIN teachers t ON t.id=s.teacher_id WHERE 1=1";
$types = ''; $params = [];

if (role() === 'teacher') {
    $sql .= " AND s.teacher_id=?"; $types .= 'i'; $params[] = uid();
} elseif ($tf > 0) {
    $sql .= " AND s.teacher_id=?"; $types .= 'i'; $params[] = $tf;
}
if ($search !== '') {
    $sql .= " AND (s.name LIKE ? OR s.reg_id LIKE ? OR s.username LIKE ?)";
    $types .= 'sss';
    $like = "%$search%";
    array_push($params, $like, $like, $like);
}
$sql .= " ORDER BY s.class_name, s.name";
$students = q($conn, $sql, $types, $params);

$isAdmin = role() === 'admin';
page_head('Students');
?>
<div class="card">
  <h2>🎓 <?php echo $isAdmin ? 'All Students' : 'My Students'; ?></h2>
  <?php msg_box(); ?>
  <div class="bar">
    <a class="btn" href="add_student.php">➕ Add Student</a>
    <form method="GET">
      <?php if ($tf) echo '<input type="hidden" name="teacher" value="' . $tf . '">'; ?>
      <input type="text" name="search" placeholder="Search name, reg ID or username" value="<?php echo h($search); ?>">
      <button type="submit">Search</button>
    </form>
  </div>
  <div class="table-wrap">
  <table>
    <tr>
      <th>Name</th><th>Reg ID</th><th>Class</th><th>Subject</th><th>Username</th>
      <?php if ($isAdmin) echo '<th>Teacher</th>'; ?>
      <th>Attendance</th><th>Actions</th>
    </tr>
    <?php foreach ($students as $s): ?>
    <tr>
      <td><a href="student_detail.php?id=<?php echo $s['id']; ?>"><?php echo h($s['name']); ?></a></td>
      <td><?php echo h($s['reg_id']); ?></td>
      <td><?php echo h($s['class_name']); ?></td>
      <td><?php echo h($s['subject']); ?></td>
      <td><?php echo $s['username'] ? h($s['username']) : '<span class="s-none">not set</span>'; ?></td>
      <?php if ($isAdmin) echo '<td>' . ($s['teacher_name'] ? h($s['teacher_name']) : '<span class="s-none">none</span>') . '</td>'; ?>
      <td><?php echo $s['tot'] ? round($s['att'] * 100 / $s['tot']) . '%' : '<span class="s-none">-</span>'; ?></td>
      <td>
        <a class="btn small" href="student_detail.php?id=<?php echo $s['id']; ?>">👁 View</a>
        <a class="btn small" href="add_student.php?id=<?php echo $s['id']; ?>">✏️ Edit</a>
        <form method="POST" onsubmit="return confirm('Delete this student and his attendance?')">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="delete_id" value="<?php echo $s['id']; ?>">
          <button class="small danger" type="submit">🗑️</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$students) echo '<tr><td colspan="8">No students found.</td></tr>'; ?>
  </table>
  </div>
</div>
<?php page_foot(); ?>
