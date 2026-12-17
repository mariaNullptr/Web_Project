# TA Portal — United International University

A Teaching Assistant recruitment website built with **PHP, MySQL, JavaScript, HTML and CSS** for **XAMPP**.

## How to run

1. Copy the `ta-portal` folder into `C:\xampp\htdocs\`
2. Open **XAMPP Control Panel** and click **Start** for **Apache** and **MySQL**
3. Open http://localhost/phpmyadmin → **Import** tab → choose `ta-portal/database/ta_portal_db.sql` → **Import**
4. Open http://localhost/ta-portal/

## Demo accounts (password for all: `123456`)

| Role    | Email                                   |
|---------|-----------------------------------------|
| Admin   | admin@uiu.ac.bd                         |
| Faculty | sarah@uiu.ac.bd, james@uiu.ac.bd        |
| Student | saika@uiu.ac.bd, priya@uiu.ac.bd, aarav@uiu.ac.bd, emily@uiu.ac.bd |

## How the website works (application flow)

1. **Admin** creates a TA position (course, faculty, slots, min CGPA, min credits, lab sections) and publishes it.
2. **Student** browses open positions and applies (uploads CV, achievements, preferred lab sections). Status = `Pending`.
3. **Admin** opens the application and clicks **Mark as Reviewed**. The site compares the student's CGPA and credits
   with the position's minimum → status becomes `Eligible` or `Not Eligible`.
4. **Faculty** sees eligible candidates for their own courses and adds them to the shortlist → `Shortlisted`.
5. **Faculty** assigns a shortlisted student to a lab section with a weekly duty schedule → `Assigned`.
6. **Student** sees the schedule on the **Duties** page.
7. **Faculty** can submit an end-of-semester **evaluation** (5 scores, total /25) and file **issue reports**,
   which the **Admin** sees on the **Reports** page.

## Folder structure

```
ta-portal/
├── index.php              → redirects to the login page
├── config/db.php          → database connection settings
├── includes/
│   ├── functions.php      → helper functions (login check, queries, uploads...)
│   ├── header.php         → sidebar + top bar (shared by all inside pages)
│   └── footer.php
├── assets/css/style.css   → ONE stylesheet for the whole site
├── assets/js/script.js    → ONE JavaScript file for the whole site
├── assets/img/logo.png
├── database/ta_portal_db.sql
├── uploads/cv/            → student CVs are saved here
├── uploads/evidence/      → report evidence files are saved here
├── login/                 → login-as, login, signup, signup2, logout
├── Admin/                 → dashboard, positions, publish/edit position, applications, applicant detail, reports
├── Faculty/               → dashboard, eligible applicants, shortlist, assign TA, evaluation, report TA
└── Student/               → dashboard, browse positions, application form, status tracker, duties
```

## Changes made to the original database

- `user.Email` was `varchar(20)` (too short) → `varchar(100)` and made **unique**
- `positions.course_code` was `int` (cannot store "CS301") → `varchar(20)`; `course_name` → `varchar(100)`
- `positions.statuts` (typo) → `status`; added `slots`, `min_cgpa`, `min_credits`
- `faculty_prfile` (typo) → `faculty_profile`
- `application_sections` used `application_id` as primary key, so a student could only pick ONE section → added its own `id`
- `lab_sections.schedule` was `datetime` → `varchar(100)` (e.g. "Mon/Wed 9:00 AM")
- `applications`: added `notes`; `status` default is `Pending`
- `student_profile`: added `student_id`
- `duty_schedule`: added `location`
- `report.severity` enum had empty values → `('Low','Medium','High')`
- Foreign keys now use `ON DELETE CASCADE` so deleting a position also deletes its sections/applications

## Security basics used

- Passwords are stored with `password_hash()` and checked with `password_verify()`
- All text put into SQL goes through `mysqli_real_escape_string()` (the `clean()` function) and numbers through `(int)`
- All text printed in HTML goes through `htmlspecialchars()` (the `e()` function)
- Every inside page calls `require_role(...)` so users can only open pages for their own role
- Uploads only accept PDF (CV) or PDF/JPG/PNG (evidence) with a size limit
