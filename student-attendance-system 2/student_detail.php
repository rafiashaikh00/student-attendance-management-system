<?php
// One student's full attendance + teacher remarks.
// Admin: any student | Teacher: own students | Student: only himself (read-only)
require_once 'auth.php';
require_login(['admin', 'teacher', 'student']);

$id = (role() === 'student') ? uid() : (int)($_GET['id'] ?? 0);
if (!$id || !can_access_student($conn, $id)) {
    header("Location: " . (role() === 'student' ? 'logout.php' : 'students.php?msg=invalid'));
    exit;
}

// Add / delete general remark (teacher adds; admin and the writing teacher can delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && role() !== 'student') {
    csrf_check();
    if (isset($_POST['add_remark']) && role() === 'teacher') {
        $text = mb_substr(trim($_POST['remark'] ?? ''), 0, 1000);
        if ($text !== '') run($conn, "INSERT INTO remarks (student_id, teacher_id, remark) VALUES (?,?,?)", "iis", [$id, uid(), $text]);
    }
    if (isset($_POST['delete_remark'])) {
        if (role() === 'admin') {
            run($conn, "DELETE FROM remarks WHERE id=? AND student_id=?", "ii", [(int)$_POST['delete_remark'], $id]);
        } else {
            run($conn, "DELETE FROM remarks WHERE id=? AND student_id=? AND teacher_id=?", "iii", [(int)$_POST['delete_remark'], $id, uid()]);
        }
    }
    header("Location: student_detail.php?id=$id&msg=remark");
    exit;
}

$stu = q1($conn, "SELECT s.*, t.name AS teacher_name FROM students s LEFT JOIN teachers t ON t.id=s.teacher_id WHERE s.id=?", "i", [$id]);

// Optional date range filter
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$sql = "SELECT date, status, remark FROM attendance WHERE student_id=?";
$types = 'i'; $params = [$id];
if (valid_date($from)) { $sql .= " AND date>=?"; $types .= 's'; $params[] = $from; } else { $from = ''; }
if (valid_date($to))   { $sql .= " AND date<=?"; $types .= 's'; $params[] = $to; }   else { $to = ''; }
$sql .= " ORDER BY date DESC";
$rows = q($conn, $sql, $types, $params);
$c = att_counts($rows);

$remarks = q($conn, "SELECT r.*, t.name AS teacher_name FROM remarks r LEFT JOIN teachers t ON t.id=r.teacher_id
                     WHERE r.student_id=? ORDER BY r.created_at DESC", "i", [$id]);

page_head('Student Attendance');
?>
<div class="card">
  <div class="bar">
    <h2 style="margin:0">🎓 <?php echo h($stu['name']); ?></h2>
    <?php if (role() !== 'student'): ?>
      <span>
        <a class="btn small" href="add_student.php?id=<?php echo $id; ?>">✏️ Edit</a>
        <a class="btn small gray" href="students.php">← Back</a>
      </span>
    <?php endif; ?>
  </div>
  <?php msg_box(); ?>
  <p class="muted">
    Reg ID: <b><?php echo h($stu['reg_id']); ?></b> &nbsp;|&nbsp;
    Class: <b><?php echo h($stu['class_name']); ?></b> &nbsp;|&nbsp;
    Subject: <b><?php echo h($stu['subject']); ?></b> &nbsp;|&nbsp;
    Teacher: <b><?php echo $stu['teacher_name'] ? h($stu['teacher_name']) : '-'; ?></b>
  </p>
</div>

<div class="grid">
  <div class="stat"><b><?php echo $c['pct'] === null ? '-' : $c['pct'] . '%'; ?></b><span>Attendance</span></div>
  <div class="stat"><b class="s-Present"><?php echo $c['Present']; ?></b><span>Present</span></div>
  <div class="stat"><b class="s-Absent"><?php echo $c['Absent']; ?></b><span>Absent</span></div>
  <div class="stat"><b class="s-Late"><?php echo $c['Late']; ?></b><span>Late</span></div>
  <div class="stat"><b class="s-Excused"><?php echo $c['Excused']; ?></b><span>Excused</span></div>
</div>

<div class="card">
  <h3>Attendance Record</h3>
  <form method="GET" class="bar" style="justify-content:flex-start">
    <?php if (role() !== 'student') echo '<input type="hidden" name="id" value="' . $id . '">'; ?>
    <label style="margin:0">From</label><input type="date" name="from" value="<?php echo h($from); ?>">
    <label style="margin:0">To</label><input type="date" name="to" value="<?php echo h($to); ?>">
    <button type="submit">Filter</button>
  </form>
  <div class="table-wrap">
  <table>
    <tr><th>Date</th><th>Status</th><th>Teacher remark</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php echo h($r['date']); ?></td>
      <td class="s-<?php echo h($r['status']); ?>"><?php echo h($r['status']); ?></td>
      <td><?php echo h($r['remark'] ?? ''); ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$rows) echo '<tr><td colspan="3">No attendance marked yet.</td></tr>'; ?>
  </table>
  </div>
  <p class="muted">Attendance % = (Present + Late) / (Present + Late + Absent). Excused days are not counted.</p>
</div>

<div class="card">
  <h3>Teacher Remarks</h3>
  <?php foreach ($remarks as $r): ?>
    <div class="remark">
      <?php echo nl2br(h($r['remark'])); ?><br>
      <small>— <?php echo $r['teacher_name'] ? h($r['teacher_name']) : 'Teacher'; ?>, <?php echo h(substr($r['created_at'], 0, 10)); ?></small>
      <?php if (role() === 'admin' || (role() === 'teacher' && (int)$r['teacher_id'] === uid())): ?>
        <form method="POST" style="float:right" onsubmit="return confirm('Delete this remark?')">
          <?php echo csrf_field(); ?>
          <button class="small danger" name="delete_remark" value="<?php echo $r['id']; ?>">🗑️</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$remarks) echo '<p class="muted">No remarks yet.</p>'; ?>

  <?php if (role() === 'teacher'): ?>
  <form method="POST">
    <?php echo csrf_field(); ?>
    <label>Add a remark</label>
    <textarea name="remark" rows="3" maxlength="1000" required placeholder="Write your remark about this student..."></textarea>
    <br><br>
    <button type="submit" name="add_remark" value="1">💬 Save Remark</button>
  </form>
  <?php endif; ?>
</div>
<?php page_foot(); ?>
