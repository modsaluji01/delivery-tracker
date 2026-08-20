# Delivery Operations Tracker

A modern, responsive, zero-dependency PHP & MySQL application for tracking card delivery operations across municipal/ward areas with sequential workflow enforcement and on-demand email reporting.

---

## 🌟 Key Features

1. **Excel Data Import**:
   - Upload ward delivery Excel files (`.xlsx` / `.xls`).
   - Automatically aggregates counts for duplicate ward entries.
2. **Sequential Worker Workflow**:
   - Strict 3-step state progression:
     1. **`Departed from Office`** (unlocks delivery inputs)
     2. **`Delivered Cards`** input
     3. **`Delivery Completed`** toggle
   - Auto-calculates pending cards and progress percentage in real time.
3. **On-Demand Email Reporting**:
   - Custom recipient email modal.
   - Dispatches formatted HTML summary reports via Gmail SMTP.
4. **Mobile & Touch Responsive**:
   - Touch-optimized dashboard layout for smartphones, tablets, and desktops.

---

## 🚀 Quick Setup Instructions

### 1. Database Setup
1. Create a MySQL database (e.g., `delivery_tracker`).
2. Import `database/schema.sql`.
3. Configure `config/database.php`:
   ```php
   return [
       'host'     => 'localhost',
       'dbname'   => 'delivery_tracker',
       'username' => 'root',
       'password' => ''
   ];
   ```

### 2. Email Configuration
1. Copy `config/email.example.php` to `config/email.php`:
   ```bash
   cp config/email.example.php config/email.php
   ```
2. Set your Gmail address and 16-character App Password.

### 3. Run Locally
```bash
php -c php.ini -S 0.0.0.0:8000
```
Open `http://localhost:8000` or `http://<your-local-ip>:8000` on mobile.

---

## 🛠️ Technology Stack
- **Backend**: PHP 8+, MySQL PDO
- **Frontend**: HTML5, Vanilla JavaScript, CSS3
- **Libraries**: SimpleXLSX (Pure PHP Excel Parser), Custom Socket SMTP Mailer
