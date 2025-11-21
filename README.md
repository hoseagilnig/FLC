# FLC - Governance & Leadership Management System

A comprehensive database and web application system for managing applications, enrollments, and results for flexible learning students in the Department of Governance & Leadership, Faculty of Arts & Social Sciences.

## Features

- **Application Management**: Complete CRUD operations for student applications with detailed applicant information
- **Enrollment Management**: Track student enrollments with automatic student number generation
- **Results Registry**: Manage student results by program, unit, and lecturer
- **Comprehensive Reports**: Dashboard with statistics on applications, enrollments, and graduations
- **Program Management**: Support for all programs under the Department of Governance & Leadership
- **Unit & Lecturer Management**: Manage units and assign lecturers to units

## Programs Supported

1. Diploma in Project Management (DPM)
2. Bachelor of Project Management (BPM)
3. Bachelor of Public Administration (BPA)
4. Master of Public Administration (MPAdmin)
5. Master of Leadership in Development (MLD)
6. Master of Resource Management (MRM)
7. Diploma in Judicial Administration (DJA)
8. Diploma in Customs Studies (DCS)
9. Diploma in Pastoral Ministry (DipPasMin)
10. Advanced Diploma in Ministry (AdvDipMin)
11. Bachelor of Theology and Ministry (BTheol&Min)

## Installation

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher (or MariaDB 10.2+)
- Web server (Apache/Nginx)
- Modern web browser

### Setup Steps

1. **Database Setup**
   ```bash
   # Import the database schema
   mysql -u root -p < database/schema.sql
   ```
   
   Or manually:
   - Create a new MySQL database
   - Import the `database/schema.sql` file using phpMyAdmin or MySQL command line

2. **Configuration**
   - Edit `config/database.php` and update database credentials:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'your_username');
     define('DB_PASS', 'your_password');
     define('DB_NAME', 'flc_governance_leadership');
     ```

3. **File Permissions**
   - Ensure the web server has read/write permissions to the directory
   - Set appropriate permissions for your environment

4. **Access the Application**
   - Open your web browser and navigate to: `http://localhost/FLC/`
   - The dashboard will display with initial statistics

## Usage

### Applications Management
- Navigate to **Applications** to add, view, edit, or delete student applications
- Filter applications by program, status, or search by name/email/phone
- Track application status (Pending, Accepted, Rejected, Withdrawn)
- Monitor graduation status for each applicant

### Enrollments Management
- Navigate to **Enrollments** to manage student enrollments
- Enroll accepted applicants (student numbers are auto-generated)
- Track enrollment status (Active, Completed, Withdrawn, Suspended)
- Record graduation dates

### Results Registry
- Navigate to **Results Registry** to enter and manage student results
- Filter by program, student, or unit
- Assign units to students with grades, marks, and lecturer information
- Track semester and year for each result

### Reports
- Navigate to **Reports** for comprehensive statistics
- View applications by program, status, gender, sector, and province
- View enrollment and graduation statistics
- Export reports for further analysis

### Units & Lecturers
- Navigate to **Units** to manage units for each program
- Navigate to **Lecturers** to manage lecturer information
- Assign lecturers to units when entering results

## Database Structure

### Main Tables
- `programs`: Program information
- `applications`: Student application details
- `enrollments`: Student enrollment records
- `units`: Unit/course information
- `lecturers`: Lecturer information
- `results`: Student results/grades
- `unit_lecturers`: Many-to-many relationship between units and lecturers

## Key Features

### Application Information Captured
- Personal details (name, gender, DOB, age, marital status)
- Contact information (email, phone, address, province, region)
- Next of kin details
- Employment information (employer, sector, job title)
- Application status and comments
- Graduation status and comments
- Student type (New or Re-admitting)

### Results Registry Features
- Student names by program
- Unit names and codes
- Unit lecturers
- Semester and year tracking
- Grades and marks
- Result status (Pass, Fail, Incomplete, Withdrawn)

### Reporting Features
- Total applications and enrollments
- Applications by program and status
- Graduation statistics (graduated vs not graduated)
- Applications by gender, sector, province
- Student type statistics

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL/MariaDB
- **Frontend**: Bootstrap 5, HTML5, CSS3, JavaScript
- **Icons**: Font Awesome 6

## File Structure

```
FLC/
├── api/                    # API endpoints
│   ├── applications.php
│   ├── enrollments.php
│   ├── results.php
│   ├── units.php
│   └── lecturers.php
├── assets/                 # Static assets
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── main.js
├── config/                 # Configuration files
│   └── database.php
├── database/              # Database schema
│   └── schema.sql
├── includes/              # Common includes
│   ├── header.php
│   └── footer.php
├── index.php              # Dashboard
├── applications.php       # Applications management
├── enrollments.php        # Enrollments management
├── results.php            # Results registry
├── reports.php            # Reports and statistics
├── units.php              # Units management
├── lecturers.php          # Lecturers management
└── README.md              # This file
```

## Security Notes

- Update database credentials in `config/database.php`
- Ensure proper file permissions
- Consider implementing user authentication for production use
- Validate and sanitize all user inputs (currently handled by prepared statements)
- Use HTTPS in production environments

## Support

For issues or questions, please contact the system administrator.

## License

This system is developed for the Department of Governance & Leadership, Faculty of Arts & Social Sciences.

