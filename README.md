# LostLink – Campus Lost & Found Portal

LostLink is a campus-based Lost & Found web application built with **HTML5, CSS3, JavaScript, Core PHP, and MySQL**, designed to run locally on **XAMPP**.

## Features
- **Home Page**: Hero call-to-action, live campus statistics, recently reported lost & found items, and a 4-step workflow guide.
- **Student Authentication**: Secure registration and login using `password_hash()`, `password_verify()`, and PHP sessions.
- **Report Lost & Found Items**: Structured forms with category, campus location suggestions, date, description, contact info, and validated image uploads saved in `uploads/`.
- **Browse & Filter**: Dedicated tabs for All, Lost, and Found items with search by name, category, location, and date filters.
- **Smart Item Matching Engine**: Pure PHP + MySQL scoring engine comparing **Category (30%)**, **Location (25%)**, **Date Proximity (20%)**, and **Item Name/Keywords (25%)** to automatically generate Suggested Matches.
- **Student Dashboard**: Manage personal lost/found reports, inspect suggested matches, edit/delete own reports, and mark items as Recovered.
- **Admin Dashboard**: Separate administrator authentication (`admin/login.php`) to monitor site stats, manage all reports, view recovered items, and manage registered students.

## XAMPP Setup Instructions

1. **Copy Project Folder**:
   Ensure the project folder is located at:
   `C:\xampp\htdocs\lostlink\`

2. **Start Apache & MySQL**:
   Open the **XAMPP Control Panel** and click **Start** for both **Apache** and **MySQL**.

3. **Import the Database in phpMyAdmin**:
   - Open `http://localhost/phpmyadmin/` in your browser.
   - Click the **Import** tab (or **SQL** tab).
   - Select the file `C:\xampp\htdocs\lostlink\database\lostlink.sql` and click **Import / Go**.
   - This creates the `lostlink` database, all tables (`users`, `items`, `matches`, `admin`), and sample test records.

4. **Check Database Config** (if needed):
   Default XAMPP settings are pre-configured in `config/db.php`:
   - Host: `localhost`
   - Database: `lostlink`
   - Username: `root`
   - Password: `""` (empty)

5. **Open LostLink**:
   Visit `http://localhost/lostlink/` in your browser.

## Demo Accounts
- **Student Login** (`http://localhost/lostlink/login.php`):
  - Email: `aarav.sharma@campus.edu`
  - Password: `Student@123`
- **Admin Login** (`http://localhost/lostlink/admin/login.php`):
  - Username: `admin` (or `admin@lostlink.edu`)
  - Password: `Admin@123`
