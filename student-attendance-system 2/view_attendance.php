<?php
require_once 'auth.php';
require_login(['admin', 'teacher']);

$date = $_GET['date'] ?? date('Y-m-d');
if (!valid_date($date)) $date = date('Y-m-d');
$class = trim($_GET['class'] ?? '');

$students = scoped_students($conn, $class);
$map = attendance_map($conn, array_column($students, 'id'), $date);
$classes = scoped_classes($conn);

$counts = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Excused' => 0, 'Not Marked' => 0];
foreach ($students as $s) {
    $st = $map[$s['id']]['status'] ?? 'Not Marked';
    $counts[$st]++;
}

page_head('Attendance Summary');
?>
<div class="card">
  <h2>📊 Attendance Summary</h2>
  <?php msg_box(); ?>

  <form method="GET" class="bar" style="justify-content:flex-start">
    <label style="margin:0">Date</label>
    <input type="date" name="date" value="<?php echo h($date); ?>" required onchange="this.form.submit()">
    <label style="margin:0">Class</label>
    <select name="class" onchange="this.form.submit()">
      <option value="">All classes</option>
      <?php foreach ($classes as $c): ?>
        <option <?php if ($c === $class) echo 'selected'; ?>><?php echo h($c); ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit">View</button>
    <?php if (role() === 'teacher'): ?>
      <a class="btn gray" href="bulk_attendance.php?date=<?php echo h($date); ?>&class=<?php echo urlencode($class); ?>">Edit this day</a>
    <?php endif; ?>
  </form>

  <div class="grid">
    <?php foreach ($counts as $label => $n): ?>
      <div class="stat"><b class="s-<?php echo $label === 'Not Marked' ? 'none' : $label; ?>"><?php echo $n; ?></b><span><?php echo $label; ?></span></div>
    <?php endforeach; ?>
  </div>

  <div class="table-wrap">
  <table>
    <tr><th>Name</th><th>Reg ID</th><th>Class</th><th>Subject</th><th>Status</th><th>Remark</th></tr>
    <?php foreach ($students as $s):
        $st = $map[$s['id']]['status'] ?? 'Not Marked';
        $cls = $st === 'Not Marked' ? 's-none' : 's-' . $st;
    ?>
    <tr>
      <td><a href="student_detail.php?id=<?php echo $s['id']; ?>"><?php echo h($s['name']); ?></a></td>
      <td><?php echo h($s['reg_id']); ?></td>
      <td><?php echo h($s['class_name']); ?></td>
      <td><?php echo h($s['subject']); ?></td>
      <td class="<?php echo $cls; ?>"><?php echo h($st); ?></td>
      <td><?php echo h($map[$s['id']]['remark'] ?? ''); ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$students) echo '<tr><td colspan="6">No students found.</td></tr>'; ?>
  </table>
  </div>
</div>
<?php page_foot(); ?>
