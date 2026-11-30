# Aqua Nhoy WRMS Laravel Test Version

This local workstation version uses Laravel 12, PHP, and SQLite. It keeps the existing WRMS screens, catalog, and station workflows. The browser sends operations to Laravel and SQLite stores records in a file on the computer.

## Start the prepared project

Open PowerShell in this folder and run:

```powershell
php artisan serve --host=127.0.0.1
```

Open http://127.0.0.1:8000 and sign in as **admin** with **admin123** for local testing. You can change the password from the station interface. Keep this build on the local workstation. The included catalog and initial stock are sample data.

## View the database

Open **database/database.sqlite** with DB Browser for SQLite. Use **Browse Data** to inspect **Orders**, **Order_Items**, **Payments**, **Inventory_Movements**, and the other tables. Inspect the live file read-only or use **Backup & Restore → Download SQLite File** in the app to inspect a copy.

## Bring in records from the browser version

In the original WRMS, export a JSON or SQLite backup. In this Laravel version, use the Backup & Restore screen to import it. Restore replaces the Laravel station records and keeps the Laravel administrator account. The original browser database stays separate. Take a backup of the Laravel data before restoring if it contains records you need.

## Code organization

| File | Responsibility |
| --- | --- |
| resources/views/station.blade.php | Existing WRMS interface rendered by Laravel |
| routes/web.php | Laravel station routes |
| app/Http/Controllers/StationController.php | Login, session, database requests, and backup endpoints |
| app/Models/StationData.php | Station records, SQLite operations, and audit entries |
| public/js/App.js | Screen behavior and existing operational workflows |
| public/js/db.js | Sends station operations to Laravel and groups related writes |
| database/schema.sql | SQLite tables and constraints applied by the migration |

The existing JavaScript still coordinates many operational workflows. Laravel handles authentication, validation of database operations, stock availability checks for sale deductions, and transaction commits. The app uses no browser database for station records.

## Initialize a clean installation

Use PHP 8.2 or newer with PDO SQLite. If dependencies are missing, run `composer install`. Copy `.env.example` to `.env` if needed, then run `php artisan key:generate` and `php artisan station:setup`. Setup prompts for the initial administrator password when the database is new.
