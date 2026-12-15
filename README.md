# Student Information System

PHP and MySQL implementation of the Student Information System dashboard. It includes account creation and login, a private dashboard, and persistent student, course, registration, attendance, result, fee, library, and report screens.

## Run with XAMPP

1. Place this folder under `htdocs` and start Apache and MySQL.
2. Open phpMyAdmin and import `database/schema.sql`. The script creates the `student_management` database, the account table if missing, and the dashboard records table.
3. If your MySQL credentials differ from XAMPP defaults, set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD`, or update `database/dbconnection.php`.
4. Visit `http://localhost/class/`, create an account, and sign in. The first dashboard visit seeds that account with the reference site's sample students and courses.

Each account's dashboard data is stored separately in MySQL. The dashboard's reset button restores its initial sample records. Profile pictures are saved in `uploads/`.

The reference dashboard uses emoji icons and CSS shapes rather than separate image assets. You can add a school logo or replacement profile artwork later if you want to brand it.
