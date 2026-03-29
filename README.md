# 🏏 IPL Office Prediction Competition — PHP App

A lightweight PHP + MySQL web app for running an IPL prediction league in your office.

---

## 📁 File Structure

```
ipl-predictor/
├── index.php           → Redirects to login/dashboard
├── login.php           → Login page
├── logout.php          → Logout handler
├── dashboard.php       → User home (stats, upcoming, recent results)
├── fixtures.php        → View fixtures & submit predictions
├── leaderboard.php     → Full rankings table + podium
├── admin.php           → Admin: add fixtures, update results, bulk import
├── admin_users.php     → Admin: add/delete/reset users
├── config.php          → DB config, helper functions, points logic
├── layout.php          → Shared nav/header/footer HTML
└── database.sql        → DB schema + sample data
```

---

## ⚙️ Setup Instructions

### 1. Requirements
- PHP 7.4+ with PDO/MySQL extension
- MySQL 5.7+ or MariaDB
- A web server (Apache, Nginx, or PHP built-in server)

### 2. Create the Database
```sql
-- In MySQL/MariaDB:
SOURCE /path/to/database.sql;
```
Or paste the contents of `database.sql` in phpMyAdmin's SQL tab.

### 3. Configure Database Connection
Edit `config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'ipl_predictor');
```

### 4. Deploy Files
Copy all PHP files to your web server's document root (e.g. `htdocs/ipl/` or `/var/www/html/ipl/`).

### 5. Open in Browser
Navigate to `http://localhost/ipl/` (or your server URL).

---

## 🔑 Default Login

| Role  | Username | Password   |
|-------|----------|------------|
| Admin | `admin`  | `password` |
| User  | `john`   | `password` |

⚠️ **Change passwords immediately after first login** (Admin → Users → Reset Password)

---

## 🎮 How It Works

### Admin Workflow
1. **Add Users** → Admin Panel → Users → Add participants
2. **Upload Fixtures** → Admin Panel → Fixtures (single) or Bulk Upload (CSV)
3. **Update Results** → After each match, Admin Panel → Update Results → select winner
4. Points are **auto-calculated** when result is saved

### User Workflow
1. **Login** → View dashboard with standings
2. **Fixtures** → Pick winning team from dropdown for each match
3. **Predictions lock** once submitted — no changes allowed
4. Points and rank update automatically after admin enters results

---

## 🏆 Points System

| Outcome         | Points |
|----------------|--------|
| Correct pick   | +2     |
| Wrong pick     | -1     |
| Unique Win ⭐  | +3     |
| No prediction  | 0      |

**Unique Win**: Only ≤ 1/3 of participants predicted the winning team → those who did get +3 instead of +2.

---

## 📤 CSV Bulk Upload Format

```
match_number,team1,team2,date(YYYY-MM-DD),time(HH:MM),venue
1,Chennai Super Kings,Mumbai Indians,2025-03-22,19:30,Wankhede Stadium
2,Royal Challengers Bengaluru,Kolkata Knight Riders,2025-03-23,15:30,Chinnaswamy
```

### Valid Team Names
```
Chennai Super Kings
Mumbai Indians
Royal Challengers Bengaluru
Kolkata Knight Riders
Delhi Capitals
Sunrisers Hyderabad
Punjab Kings
Rajasthan Royals
Gujarat Titans
Lucknow Super Giants
```

---

## 🔒 Security Notes
- Passwords are hashed with `password_hash()` (bcrypt)
- PDO prepared statements prevent SQL injection
- Admin routes are protected with `requireAdmin()`
- Predictions are immutable once submitted

---

## 🛠️ Customization
- Edit team list in `config.php` → `getIPLTeams()`
- Adjust points in `config.php` → `calculatePoints()` function
- Change unique win threshold (default: 1/3) in same function

---

## Quick Dev Test (no Apache needed)
```bash
cd ipl-predictor/
php -S localhost:8080
# Open http://localhost:8080
```
