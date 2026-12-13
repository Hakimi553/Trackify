# Trackify

Trackify is a Laravel web app for organizing group assignments and making student contributions easier to follow. 

## Current build

The current build includes these course, group, and submission workflows:

- Student and lecturer account registration, sign in, and sign out
- Role-specific dashboards and navigation
- Lecturer course creation with a shareable join code
- Assignment creation and editing with individual/group type, a due date, an optional instruction file, and lecturer-set group size
- Lecturer assignment detail pages with instructions, attachment links, and student group lists
- Lecturer course and assignment deletion with related enrollments, groups, and attachment files cleaned up
- Student course joining by code
- Students can create or join groups for group assignments, with one group per student per assignment and lecturer-set size limits
- Group members can record their own project task and completion status for the group to review
- Student access to assignment instructions and authorized file downloads
- Individual and group assignment file submissions, with private downloads and lecturer feedback
- Lecturer assignment monitor with assignment types and group counts
- Responsive pages for the current student and lecturer workflows

Lecturers choose individual or group work at the assignment level; group members can record their own task and completion status. Peer evaluation, contribution scoring, and lecturer contribution reports remain planned for later stages.

## Run locally with XAMPP

1. In XAMPP Control Panel, start **MySQL**. Apache is optional when using Laravel's development server.
2. In phpMyAdmin, create an empty database named `trackify` with the `utf8mb4` character set and collation.
3. Make sure `.env` uses `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=trackify`, and the username/password for your MySQL account.
4. From this project folder, run `php artisan migrate` to create the tables. Do not create the tables by hand.
5. Run `php artisan serve` and open `http://127.0.0.1:8000`.

Create an account at `/register`. Choose Lecturer to create a course and share its code; choose Student to join that course and view its assignments.
