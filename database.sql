CREATE DATABASE IF NOT EXISTS presensiku CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE presensiku;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS leave_requests;
DROP TABLE IF EXISTS attendance;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS classes;
SET FOREIGN_KEY_CHECKS=1;
CREATE TABLE classes (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 class_name VARCHAR(80) NOT NULL,
 academic_year VARCHAR(20) NOT NULL DEFAULT '2026/2027',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_class_year (class_name, academic_year)
) ENGINE=InnoDB;

CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 username VARCHAR(30) NOT NULL UNIQUE,
 email VARCHAR(190) DEFAULT NULL,
 student_no VARCHAR(40) DEFAULT NULL,
 role ENUM('superadmin','admin','wali','siswa') NOT NULL DEFAULT 'siswa',
 password_hash VARCHAR(255) NOT NULL,
 class_id INT UNSIGNED NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_email (email),
 UNIQUE KEY uq_student_no (student_no),
 CONSTRAINT fk_users_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE attendance (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 attendance_date DATE NOT NULL,
 status ENUM('hadir','izin','sakit','alpha') NOT NULL DEFAULT 'hadir',
 note VARCHAR(255) DEFAULT NULL,
 created_by INT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_user_date (user_id,attendance_date),
 KEY idx_attendance_date (attendance_date),
 CONSTRAINT fk_attendance_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_attendance_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE leave_requests (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 type ENUM('izin','sakit') NOT NULL,
 start_date DATE NOT NULL,
 end_date DATE NOT NULL,
 reason TEXT NOT NULL,
 proof_path VARCHAR(255) DEFAULT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 review_note VARCHAR(255) DEFAULT NULL,
 reviewed_by INT UNSIGNED NULL,
 reviewed_at DATETIME DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY idx_leave_status (status),
 CONSTRAINT fk_leave_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_leave_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO classes(class_name,academic_year) VALUES ('XI PPLG 1','2026/2027'),('XI PPLG 2','2026/2027'),('X PPLG 1','2026/2027');
-- Password semua akun demo: password
-- Hash di bawah adalah password_hash('password', PASSWORD_DEFAULT) yang valid.
INSERT INTO users(name,username,email,student_no,role,password_hash,class_id,is_active) VALUES
('Super Administrator','superadmin','superadmin@local.test',NULL,'superadmin','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',NULL,1),
('Admin Kurikulum','admin','admin@local.test',NULL,'admin','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',NULL,1),
('Wali Kelas XI PPLG 1','wali','wali@local.test',NULL,'wali','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',1,1),
('Siswa Demo','siswa','siswa@local.test','2026001','siswa','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',1,1);
