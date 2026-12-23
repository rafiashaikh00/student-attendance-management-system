-- ======================================================
-- NEW DATABASE for the updated project: attendance_system_db
-- Your old database (attendance_db) is NOT touched, it stays as backup.
-- Table names are written with the database name, so it works
-- whichever database is selected in phpMyAdmin.
-- ======================================================

CREATE DATABASE IF NOT EXISTS attendance_system_db;
USE attendance_system_db;

-- Admin
CREATE TABLE IF NOT EXISTS attendance_system_db.admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL
);

-- Teachers (created by admin)
CREATE TABLE IF NOT EXISTS attendance_system_db.teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

-- Students (each student has a login and belongs to a teacher)
CREATE TABLE IF NOT EXISTS attendance_system_db.students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    reg_id VARCHAR(50) NOT NULL,
    class_name VARCHAR(100) NOT NULL,
    subject VARCHAR(100) NOT NULL,
    username VARCHAR(100) NULL UNIQUE,
    password VARCHAR(255) NULL,
    teacher_id INT NULL,
    FOREIGN KEY (teacher_id) REFERENCES attendance_system_db.teachers(id) ON DELETE SET NULL
);

-- Attendance (one row per student per day, with optional remark)
CREATE TABLE IF NOT EXISTS attendance_system_db.attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    date DATE NOT NULL,
    status VARCHAR(20) NOT NULL,
    remark VARCHAR(255) NULL,
    FOREIGN KEY (student_id) REFERENCES attendance_system_db.students(id) ON DELETE CASCADE
);

-- Teacher remarks on a student
CREATE TABLE IF NOT EXISTS attendance_system_db.remarks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    teacher_id INT NULL,
    remark TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES attendance_system_db.students(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES attendance_system_db.teachers(id) ON DELETE SET NULL
);

-- Default admin: username = admin , password = admin123 (stored hashed)
INSERT INTO attendance_system_db.admin (username, password)
VALUES ('admin', '$2y$10$TyvjzKUV41QpfSQ0eMfH5uUlYGtVoTGXo5I1wQIkq5lIUg2LNWAlO');
