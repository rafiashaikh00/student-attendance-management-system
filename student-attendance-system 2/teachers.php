<?php
require_once 'auth.php';
require_login(['admin']);

// Delete teacher (POST only). His students stay, just without a teacher.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    csrf_check();
    run($conn, "DELETE FROM teachers WHERE id=?", "i", [(int)$_POST['delete_id']]);
    header("Location: teachers.php?msg=deleted");
    exit;
}

$search = trim($_GET['search'] ?? '');
$like = "%$search%";
$teachers = q($conn,
    "SELECT t.*, (SELECT COUNT(*) FROM students s WHERE s.teacher_id=t.id) AS student_count
     FROM teachers t WHERE t.name LIKE ? OR t.username LIKE ? ORDER BY t.name",
    "ss", [$like, $like]);

page_head('Teachers');
?>
<div class="card">
  <h2>Teachers</h2>
  <?php msg_box(); ?>
  <div class="bar">
    <a class="btn" href="add_teacher.php">➕ Add Teacher</a>
    <form method="GET">
      <input type="text" name="search" placeholder="Search name or username" value="<?php echo h($search); ?>">
      <button type="submit">Search</button>
    </form>
  </div>
  <div class="table-wrap">
  <table>
    <tr><th>ID</th><th>Name</th><th>Username</th><th>Students</th><th>Actions</th></tr>
    <?php foreach ($teachers as $t): ?>
    <tr>
      <td><?php echo $t['id']; ?></td>
      <td><?php echo h($t['name']); ?></td>
      <td><?php echo h($t['username']); ?></td>
      <td><a href="students.php?teacher=<?php echo $t['id']; ?>"><?php echo $t['student_count']; ?></a></td>
      <td>
        <a class="btn small" href="add_teacher.php?id=<?php echo $t['id']; ?>">✏️ Edit</a>
        <form method="POST" onsubmit="return confirm('Delete this teacher? His students will stay without a teacher.')">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="delete_id" value="<?php echo $t['id']; ?>">
          <button class="small danger" type="submit">🗑️ Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$teachers): ?><tr><td colspan="5">No teachers found.</td></tr><?php endif; ?>
  </table>
  </div>
</div>
<?php page_foot(); ?>
