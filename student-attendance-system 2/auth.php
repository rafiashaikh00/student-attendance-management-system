<?php
// Shared helpers used by every page
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

const STATUSES = ['Present', 'Absent', 'Late', 'Excused'];

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function role() { return $_SESSION['role'] ?? null; }
function uid()  { return (int)($_SESSION['user_id'] ?? 0); }

// Only allow listed roles on a page, otherwise go to login
function require_login(array $roles) {
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $roles, true)) {
        header("Location: login.php");
        exit;
    }
}

// ---------- Database helpers (all use prepared statements) ----------
function q($conn, $sql, $types = '', $params = []) {
    $st = $conn->prepare($sql);
    if ($params) $st->bind_param($types, ...$params);
    $st->execute();
    $res = $st->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $st->close();
    return $rows;
}
function q1($conn, $sql, $types = '', $params = []) {
    $rows = q($conn, $sql, $types, $params);
    return $rows[0] ?? null;
}
function run($conn, $sql, $types = '', $params = []) {
    $st = $conn->prepare($sql);
    if ($params) $st->bind_param($types, ...$params);
    $ok = $st->execute();
    $st->close();
    return $ok;
}

// ---------- CSRF protection for forms ----------
function csrf_field() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function csrf_check() {
    if (empty($_POST['csrf']) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        die("Invalid request. Please go back and try again.");
    }
}

// ---------- Students access rules ----------
// admin: every student | teacher: only own students | student: only himself
function can_access_student($conn, $sid) {
    $sid = (int)$sid;
    if (role() === 'admin')   return (bool)q1($conn, "SELECT id FROM students WHERE id=?", "i", [$sid]);
    if (role() === 'teacher') return (bool)q1($conn, "SELECT id FROM students WHERE id=? AND teacher_id=?", "ii", [$sid, uid()]);
    if (role() === 'student') return $sid === uid();
    return false;
}

function scoped_students($conn, $class = '') {
    $sql = "SELECT * FROM students WHERE 1=1";
    $types = ''; $params = [];
    if (role() === 'teacher') { $sql .= " AND teacher_id=?"; $types .= 'i'; $params[] = uid(); }
    if ($class !== '')        { $sql .= " AND class_name=?"; $types .= 's'; $params[] = $class; }
    $sql .= " ORDER BY class_name, name";
    return q($conn, $sql, $types, $params);
}

function scoped_classes($conn) {
    if (role() === 'teacher') {
        $rows = q($conn, "SELECT DISTINCT class_name FROM students WHERE teacher_id=? ORDER BY class_name", "i", [uid()]);
    } else {
        $rows = q($conn, "SELECT DISTINCT class_name FROM students ORDER BY class_name");
    }
    return array_column($rows, 'class_name');
}

// Attendance of many students on one date: [student_id => row]
function attendance_map($conn, $ids, $date) {
    if (!$ids) return [];
    $list = implode(',', array_map('intval', $ids));
    $rows = q($conn, "SELECT student_id, status, remark FROM attendance WHERE date=? AND student_id IN ($list)", "s", [$date]);
    $map = [];
    foreach ($rows as $r) $map[$r['student_id']] = $r;
    return $map;
}

function valid_date($d) {
    $dt = DateTime::createFromFormat('Y-m-d', (string)$d);
    return $dt && $dt->format('Y-m-d') === $d;
}

// Present + Late = attended. Excused days are not counted.
function att_counts($rows) {
    $c = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Excused' => 0];
    foreach ($rows as $r) if (isset($c[$r['status']])) $c[$r['status']]++;
    $total = $c['Present'] + $c['Late'] + $c['Absent'];
    $c['pct'] = $total ? round(($c['Present'] + $c['Late']) * 100 / $total) : null;
    return $c;
}

// ---------- Page layout ----------
function page_head($title) {
    $role = role();
    $cur = basename($_SERVER['SCRIPT_NAME']);
    $links = [];
    if ($role === 'admin') {
        $links = ['index.php' => 'Dashboard', 'teachers.php' => 'Teachers', 'students.php' => 'Students',
                  'view_attendance.php' => 'Attendance'];
    } elseif ($role === 'teacher') {
        $links = ['index.php' => 'Dashboard', 'students.php' => 'My Students', 'add_student.php' => 'Add Student',
                  'bulk_attendance.php' => 'Mark Attendance', 'view_attendance.php' => 'Attendance'];
    } elseif ($role === 'student') {
        $links = ['student_detail.php' => 'My Attendance'];
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
       . '<title>' . h($title) . '</title>'
       . '<link rel="stylesheet" href="style.css"></head><body' . ($role ? '' : ' class="auth"') . '>';
    if ($role) {
        echo '<nav class="nav"><span class="brand">📋 Attendance System</span>';
        foreach ($links as $file => $label) {
            echo '<a href="' . $file . '"' . ($file === $cur ? ' class="active"' : '') . '>' . h($label) . '</a>';
        }
        echo '<span class="who">' . h(ucfirst($role)) . ': ' . h($_SESSION['name'] ?? '') . '</span>';
        echo '<a href="logout.php" class="logout">Logout</a></nav>';
    }
    echo '<main class="wrap">';
}

function page_foot() {
    echo '</main></body></html>';
}

function msg_box() {
    $m = ['added' => 'Added successfully.', 'updated' => 'Updated successfully.', 'deleted' => 'Deleted successfully.',
          'saved' => 'Attendance saved.', 'remark' => 'Remark saved.', 'invalid' => 'Invalid request or not allowed.'];
    $k = $_GET['msg'] ?? '';
    if (isset($m[$k])) echo '<p class="msg' . ($k === 'invalid' ? ' err' : '') . '">' . h($m[$k]) . '</p>';
}
?>
