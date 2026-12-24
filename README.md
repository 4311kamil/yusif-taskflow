# TaskFlow

A task manager built with native PHP 8, MySQL (InnoDB, utf8mb4), HTML5, CSS Grid and Flexbox, and Chart.js. No PHP or JavaScript frameworks are used.

Live app: [https://ryusif.alwaysdata.net](https://ryusif.alwaysdata.net)
Repository: [https://github.com/4311kamil/yusif-taskflow](https://github.com/4311kamil/yusif-taskflow)

## What it does

- Create, edit, archive, restore, and delete tasks through PHP forms.
- Update a task's status directly from the task table.
- Search titles and descriptions and filter by status, priority, tag, or deadline state (`overdue`, next 3 days, no date).
- Sort results on the server by due date, priority, creation order, or title.
- Attach multiple tags to a task or add new lowercase tags inline. Deleting a tag removes only its links in `task_tag`; tasks stay intact.
- View SQL-aggregated counts and 4 Chart.js charts (status, priority, tags, monthly created vs completed) filtered by date range, status, priority, or tag.
- Export filtered active or archived tasks to CSV, or print reports using print styles.

## Database schema

The schema keeps the 5 tables defined in `sql/database.sql`:

- `priority`: 5 levels (Critical, High, Medium, Low, Optional).
- `status`: 4 states (Pending, In Progress, Completed, Cancelled).
- `tag`: unique lowercase labels.
- `task`: title (up to 100 chars), optional description (up to 255 chars), `due_date`, `created_at`, `updated_at`, `is_archived`, and foreign keys to `priority` and `status`.
- `task_tag`: composite primary key `(task_id, tag_id)` with `ON DELETE CASCADE` for the many-to-many link.

## Project structure

- `config/config.php`: session setup, local vs Alwaysdata DB switch, CSRF tokens, `e()` XSS escaping, flash notices, and date checks.
- `classes/`: singleton PDO connection (`Database.php`) and entity classes (`Task.php`, `Priority.php`, `Status.php`, `Tag.php`).
- `includes/`: shared top navigation header and footer.
- `pages/`: `tasks.php`, `create_task.php`, `edit_task.php`, `archive.php`, and `analytics.php`.
- `actions/`: POST handlers for task CRUD, inline status updates, archive/restore, tag deletion, and `export_csv.php`.
- `assets/css/style.css`: responsive desktop-to-mobile styles and print CSS.
- `assets/js/`: confirmation/autosubmit helper (`ui.js`) and Chart.js renderer (`charts.js`).
- `sql/database.sql`: schema and seed data.

## Security and data handling

- All SQL queries run through PDO prepared statements with bound parameters and `ATTR_EMULATE_PREPARES` disabled.
- Task creation and edits run inside PDO transactions so `task` and `task_tag` update together.
- Every state-changing POST request checks a CSRF token using `hash_equals()`.
- Form inputs are validated on the server before database writes.
- Rendered text passes through `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- CSV cells starting with `=`, `+`, `-`, `@`, tab, or carriage return are prefixed with a single quote to stop formula injection.

## Local setup

1. Start Apache and MySQL (XAMPP or LAMP) with PHP 8.0 or newer.
2. Place or symlink the folder at `/opt/lampp/htdocs/yusif-taskflow`.
3. Create the database and import seed data:

    mysql -u root -e "CREATE DATABASE IF NOT EXISTS yusif_taskflow_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    mysql -u root yusif_taskflow_db < sql/database.sql

4. Open `http://localhost/yusif-taskflow/` in a browser.

For Alwaysdata deployment, set the production credentials inside `config/config.php`. This repository uses a placeholder password (`CHANGE_ME`) instead of the live server password.
