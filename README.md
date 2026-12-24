# e-ExamSync — Exam Seating Arrangement System

A web-based system to manage exam seating arrangements, built as a college group project.

## Features

- Role-based login for admin, faculty, and students, with separate home pages for each role
- Manage departments, subjects, classrooms (seat-grid layout), students, and faculty
- Create exams and generate seating allocations automatically
- Student data import via CSV (`sample/students_sample.csv` shows the format)
- Invigilator assignment for exam halls
- Print-ready hall-wise seating charts and student admit slips
- Change-password support for all roles

## Tech Stack

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP
- **Database:** MySQL
- **Environment:** XAMPP (Apache + phpMyAdmin)

## Getting Started

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy this project folder into `htdocs` (for example `htdocs/e-ExamSync`).
3. Open phpMyAdmin and import **`database.sql`** — it creates the `exam_seating` database and all tables.
4. Optional: import **`sample/sample_data.sql`** for demo departments, subjects, classrooms, students, and an exam.
5. If your MySQL settings differ from the XAMPP defaults, update them in **`config.php`** (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).
6. Open the project in your browser via `http://localhost/e-ExamSync/`.
7. Log in with the default administrator account created by `database.sql` (username `admin`, password `admin123`) and **change the password immediately** via Change Password.

## Screenshots

![Login](assets/screenshots/login_page.png)
![Dashboard](assets/screenshots/dashboard_page.png)
![Seating chart](assets/screenshots/seating_chart_page.png)

More screenshots are in `assets/screenshots/`, and system diagrams (DFD, use case, activity, sequence, deployment, ER) are in `assets/diagrams/`.

## Documentation

Project documentation and presentation are in the [`docs/`](docs/) folder.

## Author

**Parth Sutar** — [GitHub](https://github.com/Parths2209) · Kolhapur, Maharashtra
