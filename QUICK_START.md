# ⚡ Quick Start Guide - 5 Minutes Setup

## Fastest Way to Get Started

### Step 1: Install XAMPP (2 minutes)
1. Download from: https://www.apachefriends.org/download.html
2. Install it (default location: `C:\xampp`)
3. Open **XAMPP Control Panel**
4. Click **Start** for **Apache** and **MySQL**

### Step 2: Move Your Project (1 minute)
1. Copy your project folder to: `C:\xampp\htdocs\collegeolx`
   - Or rename your current folder to `collegeolx` and move it there

### Step 3: Create Database (1 minute)
1. Open browser: `http://localhost/phpmyadmin`
2. Click **Import** tab
3. Choose file: `C:\xampp\htdocs\collegeolx\database\seed.sql`
4. Click **Go**

### Step 4: Open Website (1 minute)
1. Open browser: `http://localhost/collegeolx`
2. Done! ✅

---

## 🎯 Test Login

**Admin Account:**
- URL: `http://localhost/collegeolx/login.php`
- Email: `admin@example.com`
- Password: `Admin@123`

---

## ❌ If Something Doesn't Work

### Website shows error?
- Check Apache is running (green in XAMPP)
- Check MySQL is running (green in XAMPP)
- Make sure files are in `C:\xampp\htdocs\collegeolx\`

### Database error?
- Check MySQL is running
- Verify database `collegeolx` exists in phpMyAdmin
- Check `config/database.php` has correct settings

### Can't login?
- Make sure database is imported
- Try the default password: `Admin@123`

---

## 📞 Need More Help?

Read the detailed guide: **SETUP_GUIDE.md**


