<?php
require_once 'auth.php';
require_login(['teacher']); // only teachers mark attendance

$date = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d');
if (!valid_date($date)) $date = date('Y-m-d');
$class = trim($_POST['class'] ?? $_GET['class'] ?? '');

$students = scoped_students($conn, $class);

// Save attendance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    csrf_check();
    $allowed = array_column($students, 'id');
    $statuses = $_POST['status'] ?? [];
    $remarks = $_POST['remark'] ?? [];

    foreach ($statuses as $sid => $status) {
        $sid = (int)$sid;
        if (!in_array($sid, $allowed) || !in_array($status, STATUSES, true)) continue;

        $remark = mb_substr(trim($remarks[$sid] ?? ''), 0, 255);
        if ($remark === '') $remark = null;

        $old = q1($conn, "SELECT id FROM attendance WHERE student_id=? AND date=?", "is", [$sid, $date]);
        if ($old) {
            run($conn, "UPDATE attendance SET status=?, remark=? WHERE id=?", "ssi", [$status, $remark, $old['id']]);
        } else {
            run($conn, "INSERT INTO attendance (student_id, date, status, remark) VALUES (?,?,?,?)", "isss", [$sid, $date, $status, $remark]);
        }
    }
    header("Location: view_attendance.php?date=" . urlencode($date) . "&class=" . urlencode($class) . "&msg=saved");
    exit;
}

$saved = attendance_map($conn, array_column($students, 'id'), $date);
$classes = scoped_classes($conn);

page_head('Mark Attendance');
?>
<div class="card">
  <h2>📝 Mark Attendance</h2>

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
    <button type="submit">Load</button>
  </form>

  <form method="POST">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="date" value="<?php echo h($date); ?>">
    <input type="hidden" name="class" value="<?php echo h($class); ?>">

    <div class="bar">
      <span class="muted">Marking attendance for: <b style="color:var(--accent)"><?php echo h($date); ?></b> (already saved values are shown selected)</span>
      <button type="button" class="gray small" onclick="document.querySelectorAll('select.st').forEach(s => s.value='Present')">Mark all Present</button>
    </div>

    <div class="table-wrap">
    <table>
      <tr><th>#</th><th>Name</th><th>Reg ID</th><th>Class</th><th>Status</th><th>Remark (optional)</th></tr>
      <?php $n = 1; foreach ($students as $s):
          $cur = $saved[$s['id']]['status'] ?? '';
          $rem = $saved[$s['id']]['remark'] ?? '';
      ?>
      <tr>
        <td><?php echo $n++; ?></td>
        <td><?php echo h($s['name']); ?></td>
        <td><?php echo h($s['reg_id']); ?></td>
        <td><?php echo h($s['class_name']); ?></td>
        <td>
          <select class="st" name="status[<?php echo $s['id']; ?>]">
            <option value="">-- Select --</option>
            <?php foreach (STATUSES as $st): ?>
              <option value="<?php echo $st; ?>" <?php if ($cur === $st) echo 'selected'; ?>><?php echo $st; ?></option>
            <?php endforeach; ?>
          </select>
        </td>
        <td><input type="text" name="remark[<?php echo $s['id']; ?>]" maxlength="255" value="<?php echo h($rem); ?>" placeholder="e.g. came late"></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$students) echo '<tr><td colspan="6">No students found.</td></tr>'; ?>
    </table>
    </div>

    <?php if ($students): ?>
    <p style="text-align:center"><button type="submit" name="save" value="1">💾 Save Attendance</button></p>
    <?php endif; ?>
  </form>
</div>
<?php page_foot(); ?>
