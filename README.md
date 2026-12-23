Student Attendance Management System

A simple role-based web app for managing student attendance, built with PHP and MySQL. It has three kinds of users: Admin, Teacher and Student, and each one sees only what they need.

Features
Admin
Register new teachers (name, username, password)
Edit or delete teachers, and reset a teacher's password
Add, edit and delete students, and assign each one to a teacher
View the attendance of every student (by date, by class, or one student's full record)
See teacher remarks
Teacher
Add students and give each one a username and password
Edit or delete own students only
Mark attendance for any date (Present, Absent, Late, Excused) with an optional remark per day
"Mark all Present" shortcut
Write general remarks about a student
View the attendance summary of own students
Student
Log in with the username and password given by the teacher or admin
See the full attendance history (past and present), with date filter
See attendance percentage and counts (Present / Absent / Late / Excused)
Read teacher remarks (read-only)
Tech Stack
PHP 8 (mysqli, prepared statements)
MySQL / MariaDB
HTML and CSS (dark theme, no framework)
Runs on XAMPP (Apache + MySQL)
Setup (XAMPP)
Copy this folder into C:\xampp\htdocs\.
Start Apache and MySQL in the XAMPP Control Panel.
Open http://localhost/phpmyadmin, go to the Import tab, choose attendance_system_db.sql and click Import. This creates the database attendance_system_db with all tables.
Open http://localhost/<your-folder-name>/login.php in the browser.

If your MySQL user or password is different from the XAMPP default (root with an empty password), change them in db.php.

Default Login
Role	Username	Password
Admin	admin	admin123

Teachers and students are created from inside the app. Choose the role in the Login as dropdown on the login page.

Change the default admin password. In phpMyAdmin open the admin table, edit the row and replace the password value with your new password in plain text. It is converted to a secure hash automatically the next time you log in.

Attendance Percentage

(Present + Late) / (Present + Late + Absent) × 100. Excused days are not counted.

Project Structure
login.php              Login page for all three roles
logout.php             Ends the session
index.php              Dashboard (admin and teacher)
teachers.php           List, search and delete teachers (admin)
add_teacher.php        Add or edit a teacher (admin)
students.php           List, search and delete students
add_student.php        Add or edit a student (admin and teacher)
bulk_attendance.php    Mark attendance for a date (teacher)
view_attendance.php    Attendance summary by date and class
student_detail.php     One student's record and remarks (all roles)
auth.php               Shared helpers: sessions, access rules, layout
db.php                 Database connection
style.css              Styling
attendance_system_db.sql   Database schema and default admin
Database Tables
admin: admin accounts
teachers: teacher accounts
students: students, their login and their teacher
attendance: one row per student per date, with status and remark
remarks: general teacher remarks about a student
Security Notes
Passwords are stored hashed (password_hash)
All queries use prepared statements (protection against SQL injection)
Forms are protected with CSRF tokens, and deleting is done by POST only
Each role can open only its own pages, and a teacher can open only his own students
Possible Future Improvements
Let users change their own password
Export attendance to Excel or PDF
Monthly attendance report
License

Made for learning purposes.
