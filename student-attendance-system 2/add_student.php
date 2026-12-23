<?php
// Add a new student (no id) or edit a student (?id=5). Admin and teacher can use it.
require_once 'auth.php';
require_login(['admin', 'teacher']);

$id = (int)($_GET['id'] ?? 0);
$editing = $id > 0;
$s = ['name' => '', 'reg_id' => '', 'class_name' => '', 'subject' => '', 'username' => '', 'teacher_id' => null];

if ($editing) {
    if (!can_access_student($conn, $id)) { header("Location: students.php?msg=invalid"); exit; }
    $s = q1($conn, "SELECT * FROM students WHERE id=?", "i", [$id]);
}

$teachers = (role() === 'admin') ? q($conn, "SELECT id, name FROM teachers ORDER BY name") : [];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $reg_id = trim($_POST['reg_id'] ?? '');
    $class_name = trim($_POST['class_name'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Admin picks the teacher. A teacher's students always belong to that teacher.
    if (role() === 'admin') {
        $teacher_id = (($_POST['teacher_id'] ?? '') !== '') ? (int)$_POST['teacher_id'] : null;
    } else {
        $teacher_id = $editing ? $s['teacher_id'] : uid();
    }

    $s = ['name' => $name, 'reg_id' => $reg_id, 'class_name' => $class_name, 'subject' => $subject,
          'username' => $username, 'teacher_id' => $teacher_id];

    if ($name === '' || $reg_id === '' || $class_name === '' || $subject === '' || $username === '') {
        $error = "Please fill all fields.";
    } elseif (!$editing && $password === '') {
        $error = "Password is required for a new student.";
    } elseif (q1($conn, "SELECT id FROM students WHERE username=? AND id<>?", "si", [$username, $id])) {
        $error = "This username is already used. Choose another one.";
    } else {
        if ($editing) {
            run($conn, "UPDATE students SET name=?, reg_id=?, class_name=?, subject=?, username=?, teacher_id=? WHERE id=?",
                "sssssii", [$name, $reg_id, $class_name, $subject, $username, $teacher_id, $id]);
            if ($password !== '') {
                run($conn, "UPDATE students SET password=? WHERE id=?", "si", [password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            header("Location: students.php?msg=updated");
        } else {
            run($conn, "INSERT INTO students (name, reg_id, class_name, subject, username, password, teacher_id) VALUES (?,?,?,?,?,?,?)",
                "ssssssi", [$name, $reg_id, $class_name, $subject, $username, password_hash($password, PASSWORD_DEFAULT), $teacher_id]);
            header("Location: students.php?msg=added");
        }
        exit;
    }
}

page_head($editing ? 'Edit Student' : 'Add Student');
?>
<div class="card form-box">
  <h2><?php echo $editing ? '✏️ Edit Student' : '➕ Add New Student'; ?></h2>
  <?php if ($error) echo '<p class="msg err">' . h($error) . '</p>'; ?>
  <form method="POST">
    <?php echo csrf_field(); ?>
    <label>Name</label>
    <input type="text" name="name" value="<?php echo h($s['name']); ?>" required>

    <label>Registration ID</label>
    <input type="text" name="reg_id" value="<?php echo h($s['reg_id']); ?>" required>

    <label>Class</label>
    <input type="text" name="class_name" value="<?php echo h($s['class_name']); ?>" required>

    <label>Subject</label>
    <input type="text" name="subject" value="<?php echo h($s['subject']); ?>" required>

    <?php if (role() === 'admin'): ?>
    <label>Teacher</label>
    <select name="teacher_id">
      <option value="">-- No teacher --</option>
      <?php foreach ($teachers as $t): ?>
        <option value="<?php echo $t['id']; ?>" <?php if ((int)$s['teacher_id'] === (int)$t['id']) echo 'selected'; ?>><?php echo h($t['name']); ?></option>
      <?php endforeach; ?>
    </select>
    <?php endif; ?>

    <label>Student Username (login ID)</label>
    <input type="text" name="username" value="<?php echo h($s['username']); ?>" required>

    <label>Password <?php echo $editing ? '(leave blank to keep the current one)' : ''; ?></label>
    <div class="row">
      <input type="text" name="password" id="pw" autocomplete="off" <?php echo $editing ? '' : 'required'; ?>>
      <button type="button" class="gray" onclick="document.getElementById('pw').value=Math.random().toString(36).slice(2,10)">Generate</button>
    </div>
    <br>
    <button type="submit">💾 <?php echo $editing ? 'Update Student' : 'Add Student'; ?></button>
    <a class="btn gray" href="students.php">← Back</a>
  </form>
</div>
<?php page_foot(); ?>
