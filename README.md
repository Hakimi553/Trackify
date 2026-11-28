# Trackify

Trackify is a Laravel web app for organizing group assignments and making student contributions easier to follow. This build follows the student and lecturer workflows in the FYP1 report.

## Stage 1

The first build stage provides the foundation for the rest of the platform:

- Student and lecturer account registration, sign in, and sign out
- Role-specific dashboards and navigation
- Lecturer course creation with a shareable join code
- Assignment creation with a due date
- Student course joining by code
- A responsive page for each main workflow in the report

Group formation, task assignment and progress, file uploads, peer evaluation, contribution scoring, and lecturer reports are shown as planned screens. Their working flows belong to the next stages.

## Run locally with XAMPP

1. In XAMPP Control Panel, start **MySQL**. Apache is optional when using Laravel's development server.
2. In phpMyAdmin, create an empty database named `trackify` with the `utf8mb4` character set and collation.
3. Make sure `.env` uses `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=trackify`, and the username/password for your MySQL account.
4. From this project folder, run `php artisan migrate` to create the tables. Do not create the tables by hand.
5. Run `php artisan serve` and open `http://127.0.0.1:8000`.

Create an account at `/register`. Choose Lecturer to create a course and share its code; choose Student to join that course and view its assignments.
