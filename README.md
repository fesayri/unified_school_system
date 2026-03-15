# Unified School Management System

Welcome to your unified school management portal! This project merges the Attendance, Election, and Grading systems into a single folder with a shared database.

## 🚀 Setup Instructions

1.  **Open XAMPP Control Panel** and start **Apache** and **MySQL**.
2.  **Open phpMyAdmin** (`http://localhost/phpmyadmin`).
3.  **Create a new- Database Name: `school_mgmt_system_db`
4.  **Import the master SQL script**:
    - Click on `school_mgmt_system_db`.
    - Go to the **Import** tab.
    - Select the file: `c:\xampp\htdocs\unified_school_system\master_database.sql`.
    - Click **Go**.
5.  **Access the application**:
    - Go to `http://localhost/unified_school_system/login.php`.
6.  **Migrate Grading Data** (If you have previous JSON data):
    - Go to `http://localhost/unified_school_system/grading/migrate.php`.
    - This will move your student and class records into the MySQL database.

## 🔑 Default Accounts

| Role | Username | Password |
| :--- | :--- | :--- |
| **Admin** | `admin` | `admin123` |
| **Student** | (Register via Attendance or Election) | (User Defined) |

## 📂 Project Structure

- `/attendance` - Daily logs and monitoring.
- `/election` - School-wide voting system.
- `/grading` - Academic class records and report cards.
- `index.php` - The unified portal (Hub).
- `login.php` - Single-sign-on (SSO) page.

## ✨ Unified Features

- **Unified Database**: All data stored in `school_platform_db`.
- **Global Auth**: Single login point for all roles.
- **Master Schema**: Unified `users` table with `id_number`, `full_name`, and hashed passwords.
- **Attendance System**: Integrated with unified user IDs.
- **Election System**: Refined with modern UI, proper session management, and unified schema (`id_number`, `full_name`, role `student`).
- **Grading System**: PHP API backend with MySQL storage and JSON migration capabilities.

---
*Created by Antigravity*
