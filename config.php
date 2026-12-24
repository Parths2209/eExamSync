<?php
declare(strict_types=1);

// ---- Database (XAMPP defaults) ------------------------------------------
const DB_HOST = '127.0.0.1';
const DB_NAME = 'exam_seating';
const DB_USER = 'root';
const DB_PASS = '';

// ---- Branding -----------------------------------------------------------
const APP_NAME         = 'e-ExamSync';
const APP_SUBTITLE     = 'Exam Seating Arrangement System';
const INSTITUTION_NAME = 'D. Y. Patil School of Engineering and Management';   // printed on reports and admit slips

// ---- Limits -------------------------------------------------------------
const MAX_ROOM_ROWS = 26;   // rows are labelled A..Z
const MAX_ROOM_COLS = 20;
const PAGE_SIZE     = 50;
