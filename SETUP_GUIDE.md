# 🚀 Complete Setup Guide - CollegeOLX

## Step-by-Step Instructions to Get Your Website Running

---

## 📋 Prerequisites Checklist

Before starting, make sure you have:
- [ ] Windows/Mac/Linux computer
- [ ] Internet connection
- [ ] Basic understanding of file folders

---

## STEP 1: Install XAMPP (Web Server)

### For Windows:

1. **Download XAMPP:**
   - Go to: https://www.apachefriends.org/download.html
   - Download **XAMPP for Windows** (PHP 7.4 or 8.x)
   - Choose the installer version

2. **Install XAMPP:**
   - Run the downloaded installer
   - Click "Next" through the installation
   - **Important:** Install to `C:\xampp` (default location)
   - Click "Finish" when done

3. **Start XAMPP:**
   - Open **XAMPP Control Panel** (from Start Menu)
   - Click **Start** button next to **Apache**
   - Click **Start** button next to **MySQL**
   - Both should show green "Running" status

### For Mac:

1. Download XAMPP for Mac from the same website
2. Install it
3. Open XAMPP and start Apache and MySQL

### For Linux:

```bash
sudo apt-get install apache2 mysql-server php php-mysql
```

---

## STEP 2: Copy Project Files

### Windows:

1. **Locate your project folder:**
   - Your project is at: `D:\ET23BTCO123\OEP\WT OEP`

2. **Copy to XAMPP:**
   - Open File Explorer
   - Go to: `C:\xampp\htdocs\`
   - Create a new folder called: `collegeolx`
   - Copy ALL files from `D:\ET23BTCO123\OEP\WT OEP` to `C:\xampp\htdocs\collegeolx\`

   **OR** simply move/rename your project folder to `C:\xampp\htdocs\collegeolx`

### Mac:

Copy files to: `/Applications/XAMPP/htdocs/collegeolx/`

### Linux:

Copy files to: `/var/www/html/collegeolx/`

---

## STEP 3: Create Database

### Method 1: Using phpMyAdmin (Easiest)

1. **Open phpMyAdmin:**
   - Open your web browser
   - Go to: `http://localhost/phpmyadmin`
   - You should see the phpMyAdmin interface

2. **Import Database:**
   - Click on **"Import"** tab (top menu)
   - Click **"Choose File"** button
   - Navigate to: `C:\xampp\htdocs\collegeolx\database\seed.sql`
   - Select the file
   - Click **"Go"** button at the bottom
   - Wait for "Import has been successfully finished" message

3. **Verify Database:**
   - Click on **"Databases"** tab
   - You should see **"collegeolx"** database in the list
   - Click on it to see all tables

### Method 2: Using Command Line (Alternative)

1. Open Command Prompt (Windows) or Terminal (Mac/Linux)
2. Navigate to your project:
   ```bash
   cd C:\xampp\htdocs\collegeolx
   ```
3. Run MySQL:
   ```bash
   C:\xampp\mysql\bin\mysql.exe -u root -p < database\seed.sql
   ```
   (Press Enter when asked for password - default is empty)

---

## STEP 4: Configure Database Connection

1. **Open the file:**
   - Go to: `C:\xampp\htdocs\collegeolx\config\database.php`
   - Open it with Notepad or any text editor

2. **Check/Update these lines:**
   ```php
   define('DB_HOST', 'localhost');    // Keep as 'localhost'
   define('DB_USER', 'root');         // Keep as 'root'
   define('DB_PASS', '');             // Keep empty (no password)
   define('DB_NAME', 'collegeolx');   // Keep as 'collegeolx'
   ```

3. **Save the file** (Ctrl+S)

---

## STEP 5: Configure Website URL

1. **Open the file:**
   - Go to: `C:\xampp\htdocs\collegeolx\config\config.php`
   - Open it with Notepad

2. **Find this line (around line 10):**
   ```php
   define('SITE_URL', 'http://localhost/collegeolx');
   ```

3. **Update if needed:**
   - If your folder is named differently, change `collegeolx` to your folder name
   - Example: If folder is `WT OEP`, change to: `http://localhost/WT%20OEP`
   - (Use `%20` for spaces in URLs)

4. **Save the file**

---

## STEP 6: Set Up Password Hashes

1. **Open Command Prompt:**
   - Press `Windows Key + R`
   - Type: `cmd` and press Enter

2. **Navigate to project:**
   ```bash
   cd C:\xampp\htdocs\collegeolx
   ```

3. **Run password generator:**
   ```bash
   php setup_passwords.php
   ```

4. **Copy the generated hashes**

5. **Update database:**
   - Go to: `http://localhost/phpmyadmin`
   - Click on **collegeolx** database
   - Click on **users** table
   - Click **SQL** tab
   - Paste and run these (replace HASH_HERE with your generated hash):
   ```sql
   UPDATE users SET password_hash = 'HASH_HERE' WHERE email = 'admin@example.com';
   UPDATE users SET password_hash = 'HASH_HERE' WHERE email LIKE '%@scet.ac.in';
   ```

   **OR** use the default hashes already in the database (they should work, but less secure)

---

## STEP 7: Set File Permissions (Important!)

### Windows:
1. Right-click on `C:\xampp\htdocs\collegeolx\uploads` folder
2. Click **Properties**
3. Go to **Security** tab
4. Click **Edit**
5. Select **Users** and check **Full control**
6. Click **OK**
7. Repeat for `logs` folder

### Mac/Linux:
```bash
chmod -R 755 uploads
chmod -R 755 logs
```

---

## STEP 8: Test Your Website

1. **Open Web Browser:**
   - Open Chrome, Firefox, or Edge

2. **Go to your website:**
   - Type in address bar: `http://localhost/collegeolx`
   - Press Enter

3. **You should see:**
   - The CollegeOLX home page
   - Featured listings
   - Navigation menu

4. **Test Login:**
   - Click **"Login"** in top right
   - Email: `admin@example.com`
   - Password: `Admin@123`
   - Click **Login**
   - You should be redirected to admin dashboard

---

## STEP 9: Verify Everything Works

### Test These Features:

1. **Home Page:**
   - ✅ Should show featured listings
   - ✅ Should have navigation menu

2. **Registration:**
   - Click **"Register"**
   - Try registering with: `test@scet.ac.in`
   - Fill all fields
   - Submit form

3. **Login:**
   - Login with test account or admin account
   - Should redirect to dashboard

4. **Create Listing:**
   - After login, click **"Create Listing"**
   - Fill the form
   - Upload images
   - Submit

5. **Browse Listings:**
   - Click **"Browse"** in menu
   - Should show all listings
   - Try filters and search

---

## 🔧 Troubleshooting

### Problem: "Database connection failed"

**Solution:**
- Make sure MySQL is running in XAMPP Control Panel
- Check `config/database.php` has correct credentials
- Verify database `collegeolx` exists in phpMyAdmin

### Problem: "Page not found" or blank page

**Solution:**
- Check Apache is running in XAMPP
- Verify files are in `C:\xampp\htdocs\collegeolx\`
- Check URL is correct: `http://localhost/collegeolx`
- Look for error in browser console (F12)

### Problem: "Images not uploading"

**Solution:**
- Check `uploads` folder exists
- Verify folder permissions (Step 7)
- Check `php.ini` file in `C:\xampp\php\php.ini`:
  - `upload_max_filesize = 2M`
  - `post_max_size = 8M`

### Problem: "Can't login"

**Solution:**
- Verify database has users
- Check password hashes are correct
- Try resetting password in database:
  ```sql
  UPDATE users SET password_hash = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy' WHERE email = 'admin@example.com';
  ```

### Problem: "CSRF token error"

**Solution:**
- Clear browser cookies
- Make sure sessions are working
- Check `config/config.php` has correct `SITE_URL`

---

## 📝 Quick Reference

### Default Login Credentials:

**Admin:**
- Email: `admin@example.com`
- Password: `Admin@123`

**Regular User:**
- Email: `user1@scet.ac.in`
- Password: `User@123`

### Important URLs:

- Website: `http://localhost/collegeolx`
- phpMyAdmin: `http://localhost/phpmyadmin`
- XAMPP Control: Start Menu → XAMPP Control Panel

### Important Folders:

- Project: `C:\xampp\htdocs\collegeolx\`
- Database Config: `C:\xampp\htdocs\collegeolx\config\database.php`
- Main Config: `C:\xampp\htdocs\collegeolx\config\config.php`

---

## ✅ Success Checklist

- [ ] XAMPP installed and running
- [ ] Apache is running (green in XAMPP)
- [ ] MySQL is running (green in XAMPP)
- [ ] Files copied to `htdocs/collegeolx`
- [ ] Database imported successfully
- [ ] Database connection configured
- [ ] Website URL configured
- [ ] File permissions set
- [ ] Website opens in browser
- [ ] Can login with admin account
- [ ] Can create a listing
- [ ] Can browse listings

---

## 🎉 You're Done!

If all steps are completed and website is running, you're ready to:
- Test all features
- Customize the design
- Add your own content
- Prepare for presentation

**Need Help?** Check the `README.md` file for more details.

---

**Good Luck with Your Project! 🚀**

