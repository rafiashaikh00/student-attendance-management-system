<?php
// Add a new teacher (no id) or edit a teacher (?id=5)
require_once 'auth.php';
require_login(['admin']);

$id = (int)($_GET['id'] ?? 0);
$editing = $id > 0;
$t = ['name' => '', 'username' => ''];

if ($editing) {
    $t = q1($conn, "SELECT * FROM teachers WHERE id=?", "i", [$id]);
    if (!$t) { header("Location: teachers.php?msg=invalid"); exit; }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $t['name'] = $name;
    $t['username'] = $username;

    if ($name === '' || $username === '') {
        $error = "Name and username are required.";
    } elseif (!$editing && $password === '') {
        $error = "Password is required for a new teacher.";
    } elseif (q1($conn, "SELECT id FROM teachers WHERE username=? AND id<>?", "si", [$username, $id])) {
        $error = "This username is already used. Choose another one.";
    } else {
        if ($editing) {
            run($conn, "UPDATE teachers SET name=?, username=? WHERE id=?", "ssi", [$name, $username, $id]);
            if ($password !== '') {
                run($conn, "UPDATE teachers SET password=? WHERE id=?", "si", [password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            header("Location: teachers.php?msg=updated");
        } else {
            run($conn, "INSERT INTO teachers (name, username, password) VALUES (?,?,?)", "sss",
                [$name, $username, password_hash($password, PASSWORD_DEFAULT)]);
            header("Location: teachers.php?msg=added");
        }
        exit;
    }
}

page_head($editing ? 'Edit Teacher' : 'Add Teacher');
?>
<div class="card form-box">
  <h2><?php echo $editing ? '✏️ Edit Teacher' : '➕ Add New Teacher'; ?></h2>
  <?php if ($error) echo '<p class="msg err">' . h($error) . '</p>'; ?>
  <form method="POST">
    <?php echo csrf_field(); ?>
    <label>Name</label>
    <input type="text" name="name" value="<?php echo h($t['name']); ?>" required>

    <label>Username (teacher login ID)</label>
    <input type="text" name="username" value="<?php echo h($t['username']); ?>" required>

    <label>Password <?php echo $editing ? '(leave blank to keep the current one)' : ''; ?></label>
    <div class="row">
      <input type="text" name="password" id="pw" autocomplete="off" <?php echo $editing ? '' : 'required'; ?>>
      <button type="button" class="gray" onclick="document.getElementById('pw').value=Math.random().toString(36).slice(2,10)">Generate</button>
    </div>
    <br>
    <button type="submit">💾 <?php echo $editing ? 'Update Teacher' : 'Add Teacher'; ?></button>
    <a class="btn gray" href="teachers.php">← Back</a>
  </form>
</div>
<?php page_foot(); ?>
