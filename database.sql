-- Exam Seating Arrangement System (e-ExamSync)
-- Import this file in phpMyAdmin (or: mysql -u root < database.sql)

CREATE DATABASE IF NOT EXISTS exam_seating
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE exam_seating;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS seating;
DROP TABLE IF EXISTS exam_subjects;
DROP TABLE IF EXISTS exams;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS subjects;
DROP TABLE IF EXISTS classrooms;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS admins;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admins (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(100) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE departments (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(10)  NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE subjects (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  department_id INT UNSIGNED NOT NULL,
  semester      TINYINT UNSIGNED NOT NULL,
  code          VARCHAR(20)  NOT NULL UNIQUE,
  name          VARCHAR(120) NOT NULL,
  CONSTRAINT fk_subject_dept FOREIGN KEY (department_id)
    REFERENCES departments(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE students (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  roll_no       VARCHAR(30)  NOT NULL UNIQUE,
  name          VARCHAR(100) NOT NULL,
  department_id INT UNSIGNED NOT NULL,
  semester      TINYINT UNSIGNED NOT NULL,
  CONSTRAINT fk_student_dept FOREIGN KEY (department_id)
    REFERENCES departments(id) ON DELETE RESTRICT,
  INDEX idx_student_dept_sem (department_id, semester)
) ENGINE=InnoDB;

-- A classroom is a grid of benches: seat_rows x seat_cols (one student per seat)
CREATE TABLE classrooms (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  room_no   VARCHAR(20)  NOT NULL UNIQUE,
  building  VARCHAR(60)  NOT NULL DEFAULT '',
  seat_rows TINYINT UNSIGNED NOT NULL,
  seat_cols TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB;

-- An exam is one sitting (date + time) in which one or more subjects are written
CREATE TABLE exams (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(150) NOT NULL,
  exam_date  DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time   TIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE exam_subjects (
  exam_id    INT UNSIGNED NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (exam_id, subject_id),
  CONSTRAINT fk_es_exam    FOREIGN KEY (exam_id)    REFERENCES exams(id)    ON DELETE CASCADE,
  CONSTRAINT fk_es_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE seating (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  exam_id      INT UNSIGNED NOT NULL,
  student_id   INT UNSIGNED NOT NULL,
  subject_id   INT UNSIGNED NOT NULL,
  classroom_id INT UNSIGNED NOT NULL,
  seat_row     TINYINT UNSIGNED NOT NULL,
  seat_col     TINYINT UNSIGNED NOT NULL,
  -- these two keys are what make duplicate allocation impossible
  UNIQUE KEY uq_exam_student (exam_id, student_id),
  UNIQUE KEY uq_exam_seat (exam_id, classroom_id, seat_row, seat_col),
  CONSTRAINT fk_seat_exam      FOREIGN KEY (exam_id)      REFERENCES exams(id)      ON DELETE CASCADE,
  CONSTRAINT fk_seat_student   FOREIGN KEY (student_id)   REFERENCES students(id)   ON DELETE CASCADE,
  CONSTRAINT fk_seat_subject   FOREIGN KEY (subject_id)   REFERENCES subjects(id)   ON DELETE CASCADE,
  CONSTRAINT fk_seat_classroom FOREIGN KEY (classroom_id) REFERENCES classrooms(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Default administrator: username "admin", password "admin123"
-- Change it after the first login (menu > Change Password).
INSERT INTO admins (username, password_hash, full_name) VALUES
('admin', '$2y$10$ozBR3HYQei5AP/KNhlTjXej/a0AUuh5zl/BwueXjLFrIdsNMN402u', 'Examination Coordinator');
