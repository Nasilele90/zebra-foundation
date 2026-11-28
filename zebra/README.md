# Zebra Foundation Management System (ZFMS)

Scholarship, student and communication management system for the Zebra Foundation.

## Structure

| Path | Purpose |
|---|---|
| `index.php` | Entry point — routes to the right dashboard or sign-in |
| `config/config.php` | Central configuration (environment detection, DB, mail) |
| `includes/` | Shared infrastructure: DB connection, helpers, auth guards |
| `assets/` | CSS, JS and images actually used by the pages |
| `database/schema.sql` | Exported MySQL schema (19 tables) |
| `uploads/` | User-submitted documents and photos (PHP execution disabled) |
| `PHPMailer/` | Email library (password-reset mail) |
| `font/` + `fpdf.php` | FPDF library (application PDF export) |
| `logs/` | Application logs (web access denied) |
| `_unused_media/` | Quarantined unreferenced media — review, then delete |

## Pages

- **Auth**: `User.php` (sign in), `login.php` (register), `admin_login.php`,
  `request_reset.php`, `reset_password.php`
- **Student**: `student.php` (dashboard), `student_scholarship.php`,
  `applications_sholarship.php`, `student_flight.php`, `student_send_massages.php`,
  `student_Testemonials.php`, `student_team.php`, `contact.php`, `ping.php`
- **Admin**: `admin_dashboard.php`, `users.php`, `manage-student.php`,
  `admin_applications.php`, `admin_add_scholarship.php`, `save_scholarship.php`,
  `scholarships_list.php`, `admin_messages.php`, `Admin_send_massages.php`,
  `admin_testimonials.php`, `view_replies.php`, `generate_pdf.php`

## Database

Local development uses the `zebra` database (XAMPP, root/no password).
Production credentials live only in `config/config.php`.
Tables used by the code: `users`, `userss` (admins), `scholarships`,
`student_applications`, `messages` (contact), `messagess` (direct messages),
`replies`, `testimonials`, `password_resets`.

## Local development

1. Start Apache + MySQL in XAMPP
2. Import `database/schema.sql` into a `zebra` database
3. Open http://localhost/zebra2/
