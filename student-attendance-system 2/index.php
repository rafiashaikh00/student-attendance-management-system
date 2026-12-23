<?php
require_once 'auth.php';
require_login(['admin', 'teacher', 'student']);

// Students only have one page
if (role() === 'student') {
    header("Location: student_detail.php");
    exit;
}

$scope = (role() === 'teacher') ? " AND s.teacher_id=" . uid() : "";
$today = date('Y-m-d');

$total_students = q1($conn, "SELECT COUNT(*) c FROM students s WHERE 1=1 $scope")['c'];
$total_teachers = (role() === 'admin') ? q1($conn, "SELECT COUNT(*) c FROM teachers")['c'] : null;

$rows = q($conn, "SELECT a.status, COUNT(*) c FROM attendance a JOIN students s ON s.id=a.student_id
                  WHERE a.date=? $scope GROUP BY a.status", "s", [$today]);
$t = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Excused' => 0];
foreach ($rows as $r) $t[$r['status']] = $r['c'];
$marked = array_sum($t);

page_head('Dashboard');
?>
<h1>Welcome, <?php echo h($_SESSION['name']); ?> 👋</h1>
<?php msg_box(); ?>

<div class="grid">
  <?php if ($total_teachers !== null): ?>
    <div class="stat"><b><?php echo $total_teachers; ?></b><span>Teachers</span></div>
  <?php endif; ?>
  <div class="stat"><b><?php echo $total_students; ?></b><span><?php echo role() === 'admin' ? 'Students' : 'My Students'; ?></span></div>
  <div class="stat"><b><?php echo $marked; ?></b><span>Marked today</span></div>
  <div class="stat"><b style="color:var(--ok)"><?php echo $t['Present']; ?></b><span>Present today</span></div>
  <div class="stat"><b style="color:var(--danger)"><?php echo $t['Absent']; ?></b><span>Absent today</span></div>
</div>

<div class="grid menu">
  <?php if (role() === 'admin'): ?>
    <a class="item" href="add_teacher.php">➕ Add Teacher</a>
    <a class="item" href="teachers.php">👩‍🏫 Manage Teachers</a>
  <?php endif; ?>
  <a class="item" href="add_student.php">➕ Add Student</a>
  <a class="item" href="students.php">🎓 View Students</a>
  <?php if (role() === 'teacher'): ?>
    <a class="item" href="bulk_attendance.php">📝 Mark Attendance</a>
  <?php endif; ?>
  <a class="item" href="view_attendance.php">📊 Attendance Summary</a>
</div>
<?php page_foot(); ?>
