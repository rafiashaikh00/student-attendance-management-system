<?php
require_once 'auth.php';

if (isset($_SESSION['role'])) {
    header("Location: index.php");
    exit;
}

$tables = ['admin' => 'admin', 'teacher' => 'teachers', 'student' => 'students'];
$error = '';
$role = $_POST['role'] ?? 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($tables[$role])) $role = 'admin';
    $table = $tables[$role];
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = q1($conn, "SELECT * FROM `$table` WHERE username=? LIMIT 1", "s", [$username]);
    $ok = false;

    if ($user && !empty($user['password'])) {
        $stored = $user['password'];
        if (!empty(password_get_info($stored)['algo'])) {
            $ok = password_verify($password, $stored);
        } elseif (hash_equals($stored, $password)) {
            // Old plain-text password: accept once and convert it to a hash
            $ok = true;
            run($conn, "UPDATE `$table` SET password=? WHERE id=?", "si", [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
    }

    if ($ok) {
        session_regenerate_id(true);
        $_SESSION['role'] = $role;
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['name'] = $user['name'] ?? $user['username'];
        header("Location: index.php");
        exit;
    }
    $error = "Invalid username or password!";
}

page_head('Login');
?>
<div class="card">
  <h2>Attendance System Login</h2>
  <?php if ($error) echo '<p class="msg err">' . h($error) . '</p>'; ?>
  <form method="POST">
    <label>Login as</label>
    <select name="role">
      <option value="admin"   <?php if ($role === 'admin') echo 'selected'; ?>>Admin</option>
      <option value="teacher" <?php if ($role === 'teacher') echo 'selected'; ?>>Teacher</option>
      <option value="student" <?php if ($role === 'student') echo 'selected'; ?>>Student</option>
    </select>
    <label>Username</label>
    <input type="text" name="username" required>
    <label>Password</label>
    <input type="password" name="password" required>
    <br><br>
    <button type="submit" style="width:100%">Login</button>
  </form>
</div>
<?php page_foot(); ?>
