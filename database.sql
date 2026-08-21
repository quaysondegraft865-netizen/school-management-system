CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    role ENUM('admin', 'teacher', 'accountant', 'parent', 'super_admin') NOT NULL DEFAULT 'admin',
    teacher_id INT UNSIGNED DEFAULT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    passport_picture VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_users_teacher (teacher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (username, password_hash, full_name, role) VALUES ('admin', '$2y$10$Xf1.NJC3s89Qz5f7I2pNCOR/iFcewAgLN4U4z48pSBj4G44F8CNbu', 'Administrator', 'admin') ON DUPLICATE KEY UPDATE username = username;
INSERT INTO users (username, password_hash, full_name, role) VALUES ('superadmin', '$2y$10$uXxcf4v.7EXMZB2YTJyYs.W4dMLqertESUmwhWbQW4bsPHRZHtFlu', 'Super Administrator', 'super_admin') ON DUPLICATE KEY UPDATE username = username;

CREATE TABLE IF NOT EXISTS teachers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    teacher_code VARCHAR(30) DEFAULT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(30) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    qualification VARCHAR(120) DEFAULT NULL,
    joining_date DATE DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users ADD CONSTRAINT fk_users_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS schools (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    school_code VARCHAR(30) NOT NULL UNIQUE,
    code VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    address VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    email VARCHAR(120) DEFAULT NULL,
    password_hash VARCHAR(255) DEFAULT NULL,
    status ENUM('active', 'suspended', 'inactive') NOT NULL DEFAULT 'active',
    subscription_plan ENUM('free', 'basic', 'premium', 'enterprise') NOT NULL DEFAULT 'free',
    subscription_status ENUM('trial', 'active', 'expired', 'cancelled') NOT NULL DEFAULT 'trial',
    trial_started_at TIMESTAMP NULL DEFAULT NULL,
    trial_ends_at TIMESTAMP NULL DEFAULT NULL,
    grace_period_ends_at TIMESTAMP NULL DEFAULT NULL,
    subscription_cancelled_at TIMESTAMP NULL DEFAULT NULL,
    logo_url VARCHAR(255) DEFAULT NULL,
    school_admin_id INT UNSIGNED DEFAULT NULL,
    settings LONGTEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS classes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    school_id INT UNSIGNED DEFAULT NULL,
    class_code VARCHAR(30) NOT NULL UNIQUE,
    name VARCHAR(80) NOT NULL,
    section VARCHAR(10) DEFAULT NULL,
    academic_year VARCHAR(20) NOT NULL DEFAULT '2026-2027',
    class_teacher_id INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_classes_school (school_id),
    KEY idx_classes_teacher (class_teacher_id),
    CONSTRAINT fk_classes_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL,
    CONSTRAINT fk_classes_teacher FOREIGN KEY (class_teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subjects (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    code VARCHAR(30) NOT NULL UNIQUE,
    class_id INT UNSIGNED DEFAULT NULL,
    teacher_id INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_subjects_class (class_id),
    KEY idx_subjects_teacher (teacher_id),
    CONSTRAINT fk_subjects_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
    CONSTRAINT fk_subjects_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS students (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    admission_no VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    dob DATE DEFAULT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    email VARCHAR(120) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    class_id INT UNSIGNED DEFAULT NULL,
    guardian_id INT UNSIGNED DEFAULT NULL,
    guardian_name VARCHAR(120) DEFAULT NULL,
    guardian_phone VARCHAR(30) DEFAULT NULL,
    enrollment_date DATE DEFAULT NULL,
    status ENUM('active', 'inactive', 'graduated') NOT NULL DEFAULT 'active',
    passport_picture VARCHAR(255) DEFAULT NULL,
    skin_colour ENUM('light', 'medium', 'dark', 'other') DEFAULT NULL,
    password_hash VARCHAR(255) DEFAULT NULL,
    plain_password VARCHAR(255) DEFAULT NULL,
    link_code VARCHAR(20) DEFAULT NULL,
    link_code_expires_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_students_class (class_id),
    KEY idx_students_guardian (guardian_id),
    KEY idx_students_status (status),
    UNIQUE KEY uq_students_link_code (link_code),
    PRIMARY KEY (id),
    CONSTRAINT fk_students_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
    CONSTRAINT fk_students_guardian FOREIGN KEY (guardian_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_guardians (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    guardian_user_id INT UNSIGNED NOT NULL,
    relationship VARCHAR(30) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_student_guardian (student_id, guardian_user_id),
    KEY idx_student_guardians_student (student_id),
    KEY idx_student_guardians_guardian (guardian_user_id),
    CONSTRAINT fk_student_guardians_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_student_guardians_guardian FOREIGN KEY (guardian_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendance (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED DEFAULT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present', 'absent', 'late', 'excused') NOT NULL,
    remarks VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_attendance_student_date (student_id, attendance_date),
    KEY idx_attendance_class_date (class_id, attendance_date),
    KEY idx_attendance_date (attendance_date),
    CONSTRAINT fk_attendance_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_attendance_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fees (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    due_date DATE NOT NULL,
    paid_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    payment_date DATE DEFAULT NULL,
    payment_method ENUM('cash', 'card', 'bank', 'online', 'other') DEFAULT NULL,
    status ENUM('unpaid', 'paid', 'partial', 'overdue') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_fees_student (student_id),
    KEY idx_fees_due_date (due_date),
    KEY idx_fees_status (status),
    CONSTRAINT fk_fees_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_transactions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fee_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    guardian_user_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'GHS',
    provider VARCHAR(50) NOT NULL DEFAULT 'paystack',
    reference VARCHAR(100) NOT NULL UNIQUE,
    external_reference VARCHAR(120) DEFAULT NULL,
    status ENUM('pending', 'success', 'failed', 'cancelled') NOT NULL DEFAULT 'pending',
    payment_method ENUM('card', 'mobile_money', 'bank', 'online') DEFAULT NULL,
    gateway_response TEXT DEFAULT NULL,
    paid_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payment_tx_fee (fee_id),
    KEY idx_payment_tx_student (student_id),
    KEY idx_payment_tx_guardian (guardian_user_id),
    KEY idx_payment_tx_reference (reference),
    KEY idx_payment_tx_status (status),
    CONSTRAINT fk_payment_tx_fee FOREIGN KEY (fee_id) REFERENCES fees(id) ON DELETE CASCADE,
    CONSTRAINT fk_payment_tx_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_payment_tx_guardian FOREIGN KEY (guardian_user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO users (username, password_hash, full_name, role)
VALUES ('admin', '$2y$10$cDVRk.3VMNeigiTfkZi6JuaHyk0s.NfRR41Aq1O9aoJEf6g68hr02', 'Administrator', 'admin');

CREATE TABLE IF NOT EXISTS assessment_terms (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    academic_year VARCHAR(20) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('active', 'locked', 'published') NOT NULL DEFAULT 'active',
    published_at TIMESTAMP NULL DEFAULT NULL,
    notified_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_assessment_terms_created (created_at),
    KEY idx_assessment_terms_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_subjects (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_student_subject_term (student_id, subject_id, term_id),
    KEY idx_student_subjects_student (student_id),
    KEY idx_student_subjects_subject (subject_id),
    CONSTRAINT fk_student_subjects_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_student_subjects_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    CONSTRAINT fk_student_subjects_term FOREIGN KEY (term_id) REFERENCES assessment_terms(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assessments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED NOT NULL,
    ca_score DECIMAL(5,2) DEFAULT NULL,
    exam_score DECIMAL(5,2) DEFAULT NULL,
    grade VARCHAR(5) DEFAULT NULL,
    remarks TEXT DEFAULT NULL,
    teacher_comment TEXT DEFAULT NULL,
    headteacher_comment TEXT DEFAULT NULL,
    approved_by_teacher INT UNSIGNED DEFAULT NULL,
    approved_by_department INT UNSIGNED DEFAULT NULL,
    approved_by_headteacher INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_assessment (student_id, subject_id, term_id),
    KEY idx_assessments_student (student_id),
    KEY idx_assessments_subject (subject_id),
    CONSTRAINT fk_assessments_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_assessments_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    CONSTRAINT fk_assessments_term FOREIGN KEY (term_id) REFERENCES assessment_terms(id) ON DELETE CASCADE,
    CONSTRAINT fk_approved_teacher FOREIGN KEY (approved_by_teacher) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_approved_dept FOREIGN KEY (approved_by_department) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_approved_head FOREIGN KEY (approved_by_headteacher) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sba_scores (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED NOT NULL,
    test1 DECIMAL(5,2) DEFAULT NULL,
    group_work DECIMAL(5,2) DEFAULT NULL,
    test2 DECIMAL(5,2) DEFAULT NULL,
    project DECIMAL(5,2) DEFAULT NULL,
    sba_total DECIMAL(5,2) GENERATED ALWAYS AS (LEAST(((COALESCE(test1,0)+COALESCE(group_work,0)+COALESCE(test2,0)+COALESCE(project,0))/60)*50,50)) STORED,
    exam_score DECIMAL(5,2) DEFAULT NULL,
    total_score DECIMAL(5,2) GENERATED ALWAYS AS (LEAST(((COALESCE(test1,0)+COALESCE(group_work,0)+COALESCE(test2,0)+COALESCE(project,0))/60)*50,50) + LEAST(COALESCE(exam_score,0)/2,50)) STORED,
    grade VARCHAR(5) DEFAULT NULL,
    remarks TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sba_score (student_id, subject_id, term_id),
    KEY idx_sba_student (student_id),
    KEY idx_sba_subject (subject_id),
    CONSTRAINT fk_sba_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_sba_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    CONSTRAINT fk_sba_term FOREIGN KEY (term_id) REFERENCES assessment_terms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS grading_rules (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    scheme VARCHAR(50) NOT NULL DEFAULT 'GES',
    grade VARCHAR(5) NOT NULL,
    min_score INT NOT NULL,
    max_score INT NOT NULL,
    remark VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_scheme_grade (scheme, grade)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO grading_rules (scheme, grade, min_score, max_score, remark) VALUES
('GES', 'A1', 80, 100, 'Excellent'),
('GES', 'B2', 75, 79, 'Very Good'),
('GES', 'B3', 70, 74, 'Good'),
('GES', 'C4', 65, 69, 'Credit'),
('GES', 'C5', 60, 64, 'Credit'),
('GES', 'C6', 55, 59, 'Credit'),
('GES', 'D7', 50, 54, 'Pass'),
('GES', 'E8', 45, 49, 'Pass'),
('GES', 'F9', 0, 44, 'Fail');

CREATE TABLE IF NOT EXISTS behavior_records (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED DEFAULT NULL,
    type ENUM('positive', 'negative') NOT NULL DEFAULT 'positive',
    category ENUM('commendation', 'merit', 'demerit', 'guidance', 'disciplinary') NOT NULL,
    action TEXT NOT NULL,
    points INT NOT NULL DEFAULT 0,
    record_date DATE NOT NULL,
    recorded_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_behavior_student (student_id),
    CONSTRAINT fk_behavior_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_behavior_term FOREIGN KEY (term_id) REFERENCES assessment_terms(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS competency_assessments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED DEFAULT NULL,
    competency VARCHAR(100) NOT NULL,
    rating ENUM('BE', 'AP', 'PR', 'EX') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_competency_student (student_id),
    KEY idx_competency_subject (subject_id),
    CONSTRAINT fk_competency_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_competency_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    CONSTRAINT fk_competency_term FOREIGN KEY (term_id) REFERENCES assessment_terms(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_type ENUM('user', 'student', 'school', 'teacher') NOT NULL DEFAULT 'user',
    user_id INT UNSIGNED NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_password_resets_token (token),
    KEY idx_password_resets_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED DEFAULT NULL,
    action VARCHAR(50) NOT NULL,
    student_id INT UNSIGNED DEFAULT NULL,
    subject_id INT UNSIGNED DEFAULT NULL,
    term_id INT UNSIGNED DEFAULT NULL,
    details TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS timetable_entries (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id INT UNSIGNED NOT NULL,
    school_id INT UNSIGNED DEFAULT NULL,
    subject_id INT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED DEFAULT NULL,
    day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
    period_number TINYINT UNSIGNED NOT NULL,
    start_time TIME DEFAULT NULL,
    end_time TIME DEFAULT NULL,
    room VARCHAR(50) DEFAULT NULL,
    academic_year VARCHAR(20) NOT NULL DEFAULT '2026-2027',
    term_id INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_timetable_slot (class_id, academic_year, term_id, day_of_week, period_number),
    KEY idx_timetable_class (class_id),
    KEY idx_timetable_subject (subject_id),
    CONSTRAINT fk_timetable_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    CONSTRAINT fk_timetable_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    CONSTRAINT fk_timetable_term FOREIGN KEY (term_id) REFERENCES assessment_terms(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE schools SET subscription_status = 'trial', trial_started_at = NOW(), trial_ends_at = DATE_ADD(NOW(), INTERVAL 7 DAY), grace_period_ends_at = DATE_ADD(NOW(), INTERVAL 9 DAY) WHERE subscription_status NOT IN ('active', 'cancelled') AND trial_started_at IS NULL;

CREATE TABLE IF NOT EXISTS sms_notifications (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    term_id INT UNSIGNED NOT NULL,
    parent_user_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    phone VARCHAR(30) NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    message TEXT NOT NULL,
    status ENUM('pending', 'sent', 'failed', 'consumed') NOT NULL DEFAULT 'pending',
    sent_at TIMESTAMP NULL DEFAULT NULL,
    consumed_at TIMESTAMP NULL DEFAULT NULL,
    failure_reason VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_sms_term (term_id),
    KEY idx_sms_parent (parent_user_id),
    KEY idx_sms_student (student_id),
    KEY idx_sms_token (token),
    KEY idx_sms_status (status),
    CONSTRAINT fk_sms_term FOREIGN KEY (term_id) REFERENCES assessment_terms(id) ON DELETE CASCADE,
    CONSTRAINT fk_sms_parent FOREIGN KEY (parent_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_sms_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS academic_syllabus (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    academic_syllabus_code TEXT NOT NULL,
    title TEXT NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    description TEXT NOT NULL,
    uploader_type TEXT NOT NULL,
    uploader_id TEXT NOT NULL,
    session TEXT NOT NULL,
    timestamp INT NOT NULL,
    file_name TEXT NOT NULL,
    PRIMARY KEY (id),
    KEY idx_syllabus_class (class_id),
    KEY idx_syllabus_subject (subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity (
    activity_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    colour TEXT NOT NULL,
    icon TEXT NOT NULL,
    club_id INT UNSIGNED NOT NULL,
    description TEXT NOT NULL,
    date TEXT NOT NULL,
    PRIMARY KEY (activity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin (
    admin_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    phone TEXT NOT NULL,
    password TEXT NOT NULL,
    level TEXT NOT NULL,
    login_status TEXT NOT NULL,
    PRIMARY KEY (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_role (
    admin_role_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id INT UNSIGNED NOT NULL,
    dashboard INT NOT NULL,
    manage_academics INT NOT NULL,
    manage_employee INT NOT NULL,
    manage_student INT NOT NULL,
    manage_attendance INT NOT NULL,
    download_page INT NOT NULL,
    manage_parent INT NOT NULL,
    manage_alumni INT NOT NULL,
    PRIMARY KEY (admin_role_id),
    KEY idx_admin_role_admin (admin_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS assignment (
    assignment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    description TEXT NOT NULL,
    file_name TEXT NOT NULL,
    file_type TEXT NOT NULL,
    timestamp TEXT NOT NULL,
    PRIMARY KEY (assignment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bank (
    bank_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    account_holder_name TEXT NOT NULL,
    account_number TEXT NOT NULL,
    bank_name TEXT NOT NULL,
    branch TEXT NOT NULL,
    PRIMARY KEY (bank_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS book (
    book_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    description TEXT NOT NULL,
    author_id INT UNSIGNED NOT NULL,
    publisher_id INT UNSIGNED NOT NULL,
    book_category_id INT UNSIGNED NOT NULL,
    isbn TEXT NOT NULL,
    edition TEXT NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    quantity TEXT NOT NULL,
    timestamp INT NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    status VARCHAR(255) NOT NULL,
    price VARCHAR(255) NOT NULL,
    PRIMARY KEY (book_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS book_category (
    book_category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (book_category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS circular (
    circular_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title TEXT NOT NULL,
    reference TEXT NOT NULL,
    content TEXT NOT NULL,
    date TEXT NOT NULL,
    PRIMARY KEY (circular_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ci_sessions (
    id VARCHAR(40) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    timestamp INT UNSIGNED NOT NULL DEFAULT 0,
    data BLOB NOT NULL,
    PRIMARY KEY (id),
    KEY idx_ci_sessions_timestamp (timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS class (
    class_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    name_numeric TEXT NOT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (class_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS club (
    club_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    club_name TEXT NOT NULL,
    description TEXT NOT NULL,
    date TEXT NOT NULL,
    PRIMARY KEY (club_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS department (
    department_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    department_code TEXT NOT NULL,
    PRIMARY KEY (department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS designation (
    designation_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    department_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (designation_id),
    KEY idx_designation_department (department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dormitory (
    dormitory_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    hostel_room_id INT UNSIGNED NOT NULL,
    hostel_category_id INT UNSIGNED NOT NULL,
    capacity TEXT NOT NULL,
    address TEXT NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (dormitory_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS enquiry (
    enquiry_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category TEXT NOT NULL,
    mobile TEXT NOT NULL,
    purpose TEXT NOT NULL,
    name TEXT NOT NULL,
    whom_to_meet TEXT NOT NULL,
    email TEXT NOT NULL,
    content TEXT NOT NULL,
    date TIMESTAMP NOT NULL,
    PRIMARY KEY (enquiry_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS enquiry_category (
    enquiry_category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category TEXT NOT NULL,
    purpose TEXT NOT NULL,
    whom TEXT NOT NULL,
    PRIMARY KEY (enquiry_category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exam (
    exam_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    comment TEXT NOT NULL,
    timestamp TEXT NOT NULL,
    PRIMARY KEY (exam_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exam_question (
    exam_question_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    teacher_id TEXT NOT NULL,
    subject_id TEXT NOT NULL,
    description TEXT NOT NULL,
    class_id TEXT NOT NULL,
    file_name TEXT NOT NULL,
    file_type TEXT NOT NULL,
    timestamp TEXT NOT NULL,
    status TEXT NOT NULL,
    PRIMARY KEY (exam_question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS expense_category (
    expense_category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    PRIMARY KEY (expense_category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hostel_category (
    hostel_category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (hostel_category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hostel_room (
    hostel_room_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    room_type TEXT NOT NULL,
    num_bed TEXT NOT NULL,
    cost_bed TEXT NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (hostel_room_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS house (
    house_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (house_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoice (
    invoice_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    invoice_number TEXT NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    amount INT NOT NULL,
    discount INT NOT NULL,
    amount_paid INT NOT NULL,
    due INT NOT NULL,
    creation_timestamp TEXT NOT NULL,
    payment_method TEXT NOT NULL,
    status INT NOT NULL,
    year TEXT NOT NULL,
    PRIMARY KEY (invoice_id),
    KEY idx_invoice_student (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS language (
    phrase_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    phrase TEXT NOT NULL,
    english TEXT,
    arabic TEXT,
    french TEXT,
    korea TEXT,
    PRIMARY KEY (phrase_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS language_list (
    language_list_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(500) DEFAULT NULL,
    db_field VARCHAR(300) DEFAULT NULL,
    status VARCHAR(20) DEFAULT NULL,
    PRIMARY KEY (language_list_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `leave` (
    leave_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    leave_code TEXT NOT NULL,
    teacher_id TEXT NOT NULL,
    start_date TEXT NOT NULL,
    end_date TEXT NOT NULL,
    reason TEXT NOT NULL,
    status TEXT NOT NULL,
    PRIMARY KEY (leave_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mark (
    mark_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    exam_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    class_score1 INT NOT NULL,
    class_score2 INT NOT NULL,
    class_score3 INT NOT NULL,
    exam_score INT NOT NULL,
    comment TEXT NOT NULL,
    PRIMARY KEY (mark_id),
    KEY idx_mark_student (student_id),
    KEY idx_mark_subject (subject_id),
    KEY idx_mark_exam (exam_id),
    KEY idx_mark_class (class_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS material (
    material_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    description TEXT NOT NULL,
    file_name TEXT NOT NULL,
    file_type TEXT NOT NULL,
    timestamp TEXT NOT NULL,
    PRIMARY KEY (material_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS noticeboard (
    noticeboard_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title TEXT NOT NULL,
    location TEXT NOT NULL,
    timestamp INT NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (noticeboard_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parent (
    parent_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    password TEXT NOT NULL,
    phone TEXT NOT NULL,
    address TEXT NOT NULL,
    profession TEXT NOT NULL,
    login_status TEXT NOT NULL,
    PRIMARY KEY (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment (
    payment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    expense_category_id TEXT NOT NULL,
    title TEXT NOT NULL,
    payment_type TEXT NOT NULL,
    invoice_id TEXT NOT NULL,
    student_id TEXT NOT NULL,
    method TEXT NOT NULL,
    description TEXT NOT NULL,
    amount TEXT NOT NULL,
    discount TEXT NOT NULL,
    timestamp INT NOT NULL,
    year TEXT NOT NULL,
    PRIMARY KEY (payment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS section (
    section_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    nick_name TEXT NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (section_id),
    KEY idx_section_class (class_id),
    KEY idx_section_teacher (teacher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    settings_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type TEXT NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (settings_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sms_settings (
    sms_setting_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type TEXT NOT NULL,
    info TEXT NOT NULL,
    PRIMARY KEY (sms_setting_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS social_category (
    social_category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    colour TEXT NOT NULL,
    icon TEXT NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (social_category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student (
    student_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    birthday TEXT NOT NULL,
    age TEXT NOT NULL,
    place_birth TEXT NOT NULL,
    sex TEXT NOT NULL,
    m_tongue TEXT NOT NULL,
    religion TEXT NOT NULL,
    blood_group TEXT NOT NULL,
    address TEXT NOT NULL,
    city TEXT NOT NULL,
    state TEXT NOT NULL,
    nationality TEXT NOT NULL,
    phone TEXT NOT NULL,
    email TEXT NOT NULL,
    ps_attended TEXT NOT NULL,
    ps_address TEXT NOT NULL,
    ps_purpose TEXT NOT NULL,
    class_study TEXT NOT NULL,
    date_of_leaving TEXT NOT NULL,
    am_date TEXT NOT NULL,
    tran_cert TEXT NOT NULL,
    dob_cert TEXT NOT NULL,
    mark_join TEXT NOT NULL,
    physical_h TEXT NOT NULL,
    password TEXT NOT NULL,
    father_name TEXT NOT NULL,
    mother_name TEXT NOT NULL,
    class_id TEXT NOT NULL,
    section_id INT UNSIGNED NOT NULL,
    parent_id INT UNSIGNED NOT NULL,
    roll TEXT NOT NULL,
    transport_id INT UNSIGNED NOT NULL,
    dormitory_id INT UNSIGNED NOT NULL,
    house_id INT UNSIGNED NOT NULL,
    student_category_id INT UNSIGNED NOT NULL,
    club_id INT UNSIGNED NOT NULL,
    session TEXT NOT NULL,
    card_number TEXT NOT NULL,
    issue_date TEXT NOT NULL,
    expire_date TEXT NOT NULL,
    dormitory_room_number TEXT NOT NULL,
    more_entries TEXT NOT NULL,
    login_status TEXT NOT NULL,
    PRIMARY KEY (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_category (
    student_category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (student_category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subject (
    subject_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS teacher (
    teacher_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    role TEXT NOT NULL,
    teacher_number TEXT NOT NULL,
    birthday TEXT NOT NULL,
    sex TEXT NOT NULL,
    religion TEXT NOT NULL,
    blood_group TEXT NOT NULL,
    address TEXT NOT NULL,
    phone TEXT NOT NULL,
    email TEXT NOT NULL,
    facebook TEXT NOT NULL,
    twitter TEXT NOT NULL,
    googleplus TEXT NOT NULL,
    linkedin TEXT NOT NULL,
    qualification TEXT NOT NULL,
    marital_status TEXT NOT NULL,
    file_name TEXT NOT NULL,
    password TEXT NOT NULL,
    department_id INT UNSIGNED NOT NULL,
    designation_id INT UNSIGNED NOT NULL,
    date_of_joining TEXT NOT NULL,
    joining_salary TEXT NOT NULL,
    status INT NOT NULL,
    date_of_leaving TEXT NOT NULL,
    bank_id INT UNSIGNED NOT NULL,
    login_status TEXT NOT NULL,
    PRIMARY KEY (teacher_id),
    KEY idx_teacher_department (department_id),
    KEY idx_teacher_designation (designation_id),
    KEY idx_teacher_bank (bank_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport (
    transport_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    transport_route_id INT UNSIGNED NOT NULL,
    vehicle_id INT UNSIGNED NOT NULL,
    route_fare TEXT NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (transport_id),
    KEY idx_transport_route (transport_route_id),
    KEY idx_transport_vehicle (vehicle_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transport_route (
    transport_route_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    description TEXT NOT NULL,
    PRIMARY KEY (transport_route_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vehicle (
    vehicle_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name TEXT NOT NULL,
    vehicle_number TEXT NOT NULL,
    vehicle_model TEXT NOT NULL,
    vehicle_quantity TEXT NOT NULL,
    year_made TEXT NOT NULL,
    driver_name TEXT NOT NULL,
    driver_license TEXT NOT NULL,
    driver_contact TEXT NOT NULL,
    description TEXT NOT NULL,
    status TEXT NOT NULL,
    PRIMARY KEY (vehicle_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS beca_results (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    subject VARCHAR(120) NOT NULL,
    raw_score DECIMAL(5,2) NOT NULL,
    standardized_score DECIMAL(5,2) DEFAULT NULL,
    rank_position INT DEFAULT NULL,
    total_students INT DEFAULT NULL,
    percentage DECIMAL(5,2) DEFAULT NULL,
    grade VARCHAR(5) DEFAULT NULL,
    remark TEXT DEFAULT NULL,
    academic_year VARCHAR(20) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_beca_student (student_id),
    KEY idx_beca_year (academic_year),
    CONSTRAINT fk_beca_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lesson_plans (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    teacher_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED DEFAULT NULL,
    topic VARCHAR(255) NOT NULL,
    objectives TEXT NOT NULL,
    materials TEXT DEFAULT NULL,
    activities TEXT NOT NULL,
    assessment TEXT DEFAULT NULL,
    homework TEXT DEFAULT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    status ENUM('planned', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'planned',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_lesson_teacher (teacher_id),
    KEY idx_lesson_subject (subject_id),
    KEY idx_lesson_class (class_id),
    KEY idx_lesson_term (term_id),
    CONSTRAINT fk_lesson_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    CONSTRAINT fk_lesson_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    CONSTRAINT fk_lesson_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    CONSTRAINT fk_lesson_term FOREIGN KEY (term_id) REFERENCES assessment_terms(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exercises (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    teacher_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED DEFAULT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT DEFAULT NULL,
    instructions TEXT NOT NULL,
    total_marks DECIMAL(5,2) NOT NULL DEFAULT 0,
    duration_minutes INT DEFAULT NULL,
    due_date DATETIME DEFAULT NULL,
    attachment VARCHAR(255) DEFAULT NULL,
    status ENUM('draft', 'published', 'closed') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_exercise_teacher (teacher_id),
    KEY idx_exercise_subject (subject_id),
    KEY idx_exercise_class (class_id),
    KEY idx_exercise_term (term_id),
    CONSTRAINT fk_exercise_teacher FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    CONSTRAINT fk_exercise_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    CONSTRAINT fk_exercise_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    CONSTRAINT fk_exercise_term FOREIGN KEY (term_id) REFERENCES assessment_terms(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS exercise_submissions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    exercise_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    submission_text TEXT DEFAULT NULL,
    attachment VARCHAR(255) DEFAULT NULL,
    marks_obtained DECIMAL(5,2) DEFAULT NULL,
    feedback TEXT DEFAULT NULL,
    submitted_at TIMESTAMP NULL DEFAULT NULL,
    graded_at TIMESTAMP NULL DEFAULT NULL,
    graded_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_submission_exercise (exercise_id),
    KEY idx_submission_student (student_id),
    CONSTRAINT fk_submission_exercise FOREIGN KEY (exercise_id) REFERENCES exercises(id) ON DELETE CASCADE,
    CONSTRAINT fk_submission_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_submission_grader FOREIGN KEY (graded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alumni (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED DEFAULT NULL,
    first_name VARCHAR(120) NOT NULL,
    last_name VARCHAR(120) NOT NULL,
    email VARCHAR(255) DEFAULT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    graduation_year VARCHAR(20) NOT NULL,
    current_occupation VARCHAR(255) DEFAULT NULL,
    employer VARCHAR(255) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_alumni_student (student_id),
    KEY idx_alumni_year (graduation_year),
    CONSTRAINT fk_alumni_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscriptions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    school_id INT UNSIGNED NOT NULL,
    plan_name VARCHAR(120) NOT NULL,
    plan_code VARCHAR(50) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'GHS',
    billing_cycle ENUM('monthly', 'quarterly', 'yearly') NOT NULL DEFAULT 'monthly',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('active', 'expired', 'cancelled', 'pending') NOT NULL DEFAULT 'pending',
    payment_method VARCHAR(50) DEFAULT NULL,
    transaction_reference VARCHAR(120) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_subscription_school (school_id),
    KEY idx_subscription_status (status),
    CONSTRAINT fk_subscription_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS school_settings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    school_id INT UNSIGNED NOT NULL,
    setting_key VARCHAR(120) NOT NULL,
    setting_value TEXT DEFAULT NULL,
    data_type ENUM('text', 'number', 'date', 'boolean', 'json') NOT NULL DEFAULT 'text',
    is_public BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_school_setting (school_id, setting_key),
    KEY idx_school_settings_school (school_id),
    CONSTRAINT fk_school_settings_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_transport (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    transport_id INT UNSIGNED NOT NULL,
    route_id INT UNSIGNED DEFAULT NULL,
    pickup_point VARCHAR(255) DEFAULT NULL,
    dropoff_point VARCHAR(255) DEFAULT NULL,
    fee_amount DECIMAL(10,2) DEFAULT NULL,
    academic_year VARCHAR(20) NOT NULL,
    status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_student_transport_student (student_id),
    KEY idx_student_transport_route (route_id),
    CONSTRAINT fk_student_transport_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_student_transport FOREIGN KEY (transport_id) REFERENCES transport(transport_id) ON DELETE CASCADE,
    CONSTRAINT fk_student_route FOREIGN KEY (route_id) REFERENCES transport_route(transport_route_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS online_exams (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT DEFAULT NULL,
    subject_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED DEFAULT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    duration_minutes INT NOT NULL DEFAULT 60,
    pass_mark DECIMAL(5,2) NOT NULL DEFAULT 50.00,
    total_marks DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    start_time DATETIME DEFAULT NULL,
    end_time DATETIME DEFAULT NULL,
    status ENUM('draft', 'published', 'closed', 'archived') NOT NULL DEFAULT 'draft',
    randomize_questions BOOLEAN NOT NULL DEFAULT FALSE,
    randomize_answers BOOLEAN NOT NULL DEFAULT FALSE,
    show_results BOOLEAN NOT NULL DEFAULT TRUE,
    max_attempts INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_exam_subject (subject_id),
    KEY idx_exam_class (class_id),
    KEY idx_exam_teacher (teacher_id),
    KEY idx_exam_status (status),
    CONSTRAINT fk_exam_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    CONSTRAINT fk_exam_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    CONSTRAINT fk_exam_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_exam_term FOREIGN KEY (term_id) REFERENCES assessment_terms(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS online_exam_questions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    exam_id INT UNSIGNED NOT NULL,
    question_text TEXT NOT NULL,
    question_image VARCHAR(255) DEFAULT NULL,
    question_type ENUM('mcq', 'true_false', 'short_answer', 'theory') NOT NULL DEFAULT 'mcq',
    options JSON DEFAULT NULL,
    correct_answer TEXT DEFAULT NULL,
    marks DECIMAL(5,2) NOT NULL DEFAULT 1.00,
    question_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_exam_question_exam (exam_id),
    CONSTRAINT fk_exam_question_exam FOREIGN KEY (exam_id) REFERENCES online_exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS online_exam_attempts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    exam_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME DEFAULT NULL,
    submitted_at DATETIME DEFAULT NULL,
    score DECIMAL(5,2) DEFAULT NULL,
    percentage DECIMAL(5,2) DEFAULT NULL,
    passed BOOLEAN DEFAULT NULL,
    status ENUM('in_progress', 'submitted', 'graded', 'timeout') NOT NULL DEFAULT 'in_progress',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_exam_attempt (exam_id, student_id, status),
    KEY idx_exam_attempt_exam (exam_id),
    KEY idx_exam_attempt_student (student_id),
    CONSTRAINT fk_exam_attempt_exam FOREIGN KEY (exam_id) REFERENCES online_exams(id) ON DELETE CASCADE,
    CONSTRAINT fk_exam_attempt_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS online_exam_answers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    attempt_id INT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NOT NULL,
    answer_text TEXT DEFAULT NULL,
    is_correct BOOLEAN DEFAULT NULL,
    marks_obtained DECIMAL(5,2) DEFAULT NULL,
    graded_by INT UNSIGNED DEFAULT NULL,
    graded_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_exam_answer_attempt (attempt_id),
    KEY idx_exam_answer_question (question_id),
    CONSTRAINT fk_exam_answer_attempt FOREIGN KEY (attempt_id) REFERENCES online_exam_attempts(id) ON DELETE CASCADE,
    CONSTRAINT fk_exam_answer_question FOREIGN KEY (question_id) REFERENCES online_exam_questions(id) ON DELETE CASCADE,
    CONSTRAINT fk_exam_answer_grader FOREIGN KEY (graded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
