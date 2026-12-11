# RaktSetu (RaktSetu BBMS)

A procedural PHP + MySQL (mysqli) web application for managing blood bank inventory, donors, recipients, hospitals, blood camps, and blood requests.

## Tech Stack
- **Backend:** PHP (procedural, `mysqli` with prepared statements & transactions)
- **Database:** MySQL (`bloodbank`) via XAMPP / phpMyAdmin
- **Frontend:** Tailwind CSS (RaktSetu UI), Material Symbols Outlined, Chart.js

## Setup Steps (XAMPP)
1. Place the project folder inside `C:\xampp\htdocs\BBMS` (or `C:\xampp\htdocs\bloodbank`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), select the `bloodbank` database, and run the SQL in `changes.sql` (creates `v_blood_requests` view, search indexes, and the `users` table).
4. Open `http://localhost/BBMS/` in your browser.

## Default Admin Login
- **URL:** `http://localhost/BBMS/login.php`
- **Username:** `admin`
- **Password:** `admin123`

## Feature List
- **Admin Authentication & Guard:** Session-protected admin pages (`check.php`) and logged-in-only admin creation (`admin_add.php`).
- **Blood Inventory Dashboard (`dashboard.php`):** Real-time stock for all 8 blood groups, `< 3` units low-stock red alert banner & card highlights, KPI counts, interactive notification bell, and a Chart.js stock bar chart.
- **Donor Management (`donor_add.php`, `donor_list.php`, `donor_edit.php`):** Server-side validation (age 18–65, 10-digit phone, valid blood group), 90-day donation eligibility check, atomic transactions (donor + donation + stock increase), search/filter, and FK-safe delete.
- **Recipient & Request Workflow (`recipient_add.php`, `recipient_list.php`, `recipient_edit.php`, `request_add.php`, `request_list.php`):** Live stock check, SQL VIEW `v_blood_requests`, atomic transaction on request approval (deducts stock only if sufficient), and status filtering.
- **Hospitals, Camps & History (`hospitals.php`, `camps.php`, `donation_history.php`):** Manage partner hospitals and blood camps with FK-safe delete, plus full donation history (`JOIN donor, donation, blood_camp`).
- **Public & User Portal (`public_stock.php`, `user_signup.php`, `user_login.php`, `user_request.php`):** Public blood availability view and separate normal-user accounts (`role='user'`) to submit online `Pending` blood requests.
