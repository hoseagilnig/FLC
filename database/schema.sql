-- Database Schema for Flexible Learning Center
-- Department of Governance & Leadership

CREATE DATABASE IF NOT EXISTS flc_governance_leadership;
USE flc_governance_leadership;

-- Programs Table
CREATE TABLE programs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    program_code VARCHAR(50) UNIQUE NOT NULL,
    program_name VARCHAR(255) NOT NULL,
    program_type ENUM('Diploma', 'Bachelor', 'Master', 'Advanced Diploma', 'Other') NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert Programs
INSERT INTO programs (program_code, program_name, program_type) VALUES
('DPM', 'Diploma in Project Management', 'Diploma'),
('BPM', 'Bachelor of Project Management', 'Bachelor'),
('BPA', 'Bachelor of Public Administration', 'Bachelor'),
('MPAdmin', 'Master of Public Administration', 'Master'),
('MLD', 'Master of Leadership in Development', 'Master'),
('MRM', 'Master of Resource Management', 'Master'),
('DJA', 'Diploma in Judicial Administration', 'Diploma'),
('DCS', 'Diploma in Customs Studies', 'Diploma'),
('DipPasMin', 'Diploma in Pastoral Ministry', 'Diploma'),
('AdvDipMin', 'Advanced Diploma in Ministry', 'Advanced Diploma'),
('BTheol&Min', 'Bachelor of Theology and Ministry', 'Bachelor');

-- Applications Table
CREATE TABLE applications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    program_id INT NOT NULL,
    application_date DATE NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    gender ENUM('Male', 'Female', 'Other') NOT NULL,
    date_of_birth DATE,
    age INT,
    marital_status ENUM('Single', 'Married', 'Divorced', 'Widowed', 'Other') NOT NULL,
    email VARCHAR(255),
    phone VARCHAR(50),
    address TEXT,
    province VARCHAR(100),
    region VARCHAR(100),
    next_of_kin_name VARCHAR(255),
    next_of_kin_relationship VARCHAR(100),
    next_of_kin_contact VARCHAR(100),
    student_type ENUM('New', 'Re-admitting') NOT NULL DEFAULT 'New',
    employer VARCHAR(255),
    sector ENUM('Private', 'Public', 'NGO', 'Self-employed', 'Unemployed', 'Other') NOT NULL,
    job_title VARCHAR(255),
    application_status ENUM('Pending', 'Accepted', 'Rejected', 'Withdrawn') DEFAULT 'Pending',
    application_comments TEXT,
    graduation_status ENUM('Not Graduated', 'Graduated', 'In Progress') DEFAULT 'Not Graduated',
    graduation_comments TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE,
    INDEX idx_program (program_id),
    INDEX idx_status (application_status),
    INDEX idx_graduation (graduation_status)
);

-- Students/Enrollments Table
CREATE TABLE enrollments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    application_id INT NOT NULL,
    program_id INT NOT NULL,
    student_number VARCHAR(50) UNIQUE,
    enrollment_date DATE NOT NULL,
    enrollment_status ENUM('Active', 'Completed', 'Withdrawn', 'Suspended') DEFAULT 'Active',
    graduation_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE,
    INDEX idx_student_number (student_number),
    INDEX idx_program_enrollment (program_id),
    INDEX idx_status_enrollment (enrollment_status)
);

-- Units Table
CREATE TABLE units (
    id INT PRIMARY KEY AUTO_INCREMENT,
    program_id INT NOT NULL,
    unit_code VARCHAR(50) NOT NULL,
    unit_name VARCHAR(255) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_unit_program (program_id, unit_code),
    INDEX idx_program_unit (program_id)
);

-- Lecturers Table
CREATE TABLE lecturers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255),
    phone VARCHAR(50),
    department VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Unit Lecturers (Many-to-Many relationship)
CREATE TABLE unit_lecturers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    unit_id INT NOT NULL,
    lecturer_id INT NOT NULL,
    semester VARCHAR(50),
    year INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE,
    FOREIGN KEY (lecturer_id) REFERENCES lecturers(id) ON DELETE CASCADE,
    UNIQUE KEY unique_unit_lecturer_semester (unit_id, lecturer_id, semester, year),
    INDEX idx_unit (unit_id),
    INDEX idx_lecturer (lecturer_id)
);

-- Results Registry Table
CREATE TABLE results (
    id INT PRIMARY KEY AUTO_INCREMENT,
    enrollment_id INT NOT NULL,
    unit_id INT NOT NULL,
    lecturer_id INT,
    semester VARCHAR(50),
    year INT,
    grade VARCHAR(10),
    marks DECIMAL(5,2),
    status ENUM('Pass', 'Fail', 'Incomplete', 'Withdrawn') DEFAULT 'Incomplete',
    comments TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE,
    FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE CASCADE,
    FOREIGN KEY (lecturer_id) REFERENCES lecturers(id) ON DELETE SET NULL,
    INDEX idx_enrollment (enrollment_id),
    INDEX idx_unit (unit_id),
    INDEX idx_lecturer (lecturer_id),
    INDEX idx_semester_year (semester, year)
);

