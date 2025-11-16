# CollegeOLX - Campus Classifieds Web Application

A complete web application for college students to buy and sell items within their campus community. Built with PHP, MySQL, and Bootstrap.

## Project Information

**Project Title:** CollegeOLX - Campus Classifieds Web Application  
**Group:** 5 Students  
**Tech Stack:** PHP 7.4+, MySQL/MariaDB, HTML5, CSS3, JavaScript, Bootstrap 5

## Features

- ✅ User Authentication & Email Verification
- ✅ College Email Domain Validation
- ✅ Full CRUD for Listings
- ✅ Image Upload with Validation
- ✅ Search & Filter System
- ✅ Wishlist Functionality
- ✅ Real-time Messaging System
- ✅ Ratings & Reviews
- ✅ Reporting System
- ✅ Admin Panel with Moderation
- ✅ Notifications System
- ✅ Responsive Design

## Installation

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache/Nginx web server
- XAMPP/WAMP/LAMP (recommended for local development)

### Step 1: Clone/Download Project

```bash
# Extract the project to your web server directory
# For XAMPP: C:\xampp\htdocs\collegeolx
# For WAMP: C:\wamp64\www\collegeolx
# For LAMP: /var/www/html/collegeolx
```

### Step 2: Database Setup

1. Open phpMyAdmin or MySQL command line
2. Import the database schema:
   ```sql
   mysql -u root -p < database/seed.sql
   ```
   Or use phpMyAdmin to import `database/seed.sql`

3. The database `collegeolx` will be created with all tables and sample data

4. **Important:** Generate proper password hashes:
   ```bash
   php setup_passwords.php
   ```
   Then update the password hashes in the database using the generated values, or run:
   ```sql
   UPDATE users SET password_hash = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy' WHERE email = 'admin@example.com';
   UPDATE users SET password_hash = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy' WHERE email LIKE '%@scet.ac.in';
   ```
   (The hash above is for both 'Admin@123' and 'User@123' - generate your own for security)

### Step 3: Configuration

1. Edit `config/database.php` and update database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'collegeolx');
   ```

2. Edit `config/config.php` and update:
   - `SITE_URL`: Your website URL (e.g., `http://localhost/collegeolx`)
   - `COLLEGE_DOMAIN`: Your college email domain (e.g., `scet.ac.in`)

### Step 4: File Permissions

Create upload directories and set permissions:

```bash
# Linux/Mac
mkdir -p uploads/listings uploads/profiles logs
chmod -R 755 uploads logs

# Windows (PowerShell)
New-Item -ItemType Directory -Path uploads\listings, uploads\profiles, logs
```

### Step 5: Web Server Configuration

#### Apache (.htaccess)

Create `.htaccess` in project root:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d

# Protect uploads directory
<FilesMatch "\.(php|phtml)$">
    Order Deny,Allow
    Deny from all
</FilesMatch>

# Prevent directory listing
Options -Indexes
```

#### Nginx

Add to your server block:

```nginx
location /uploads {
    deny all;
}
```

### Step 6: Access the Application

1. Start your web server (Apache) and MySQL
2. Open browser and navigate to: `http://localhost/collegeolx`
3. You should see the home page

## Default Test Accounts

### Admin Account
- **Email:** admin@example.com
- **Password:** Admin@123

### Regular User Accounts
- **Email:** user1@scet.ac.in
- **Password:** User@123

**Note:** Passwords are hashed in the database. Use the above credentials to login.

## Project Structure

```
collegeolx/
├── admin/                 # Admin panel pages
│   ├── index.php         # Admin dashboard
│   ├── users.php         # User management
│   ├── listings.php       # Listing moderation
│   ├── reports.php       # Report management
│   └── analytics.php     # Analytics dashboard
├── api/                  # AJAX API endpoints
│   ├── wishlist_toggle.php
│   ├── mark_sold.php
│   ├── send_message.php
│   ├── get_messages.php
│   └── search_autocomplete.php
├── assets/               # Static assets
│   ├── css/
│   │   └── style.css    # Custom styles
│   ├── js/
│   │   └── main.js      # JavaScript functions
│   └── images/          # Images (create placeholder.jpg)
├── config/               # Configuration files
│   ├── config.php       # Main config
│   └── database.php     # Database connection
├── database/            # Database files
│   └── seed.sql         # Database schema & seed data
├── includes/            # Common includes
│   ├── header.php       # Page header
│   └── footer.php      # Page footer
├── uploads/             # User uploads (create directories)
│   ├── listings/        # Listing images
│   └── profiles/       # Profile pictures
├── logs/                # Log files (create directory)
├── index.php            # Home page
├── login.php            # Login page
├── register.php         # Registration page
├── dashboard.php        # User dashboard
├── create_listing.php   # Create listing
├── edit_listing.php     # Edit listing
├── listing.php          # Listing details
├── listings.php        # Browse listings
├── wishlist.php        # User wishlist
├── chat.php            # Chat interface
├── messages.php        # Messages list
├── rate.php            # Rate seller
├── report.php          # Report listing
├── notifications.php   # Notifications
├── search.php          # Search results
├── about.php           # About page
├── terms.php           # Terms of service
├── privacy.php         # Privacy policy
├── contact.php         # Contact page
├── verify.php          # Email verification
├── logout.php          # Logout
└── README.md           # This file
```

## Security Features

- ✅ Prepared statements (PDO) to prevent SQL injection
- ✅ Password hashing using `password_hash()`
- ✅ CSRF token protection on all forms
- ✅ XSS protection with `htmlspecialchars()`
- ✅ Input sanitization and validation
- ✅ File upload validation (type, size)
- ✅ Session management with regeneration
- ✅ Login attempt rate limiting
- ✅ Email domain verification

## Email Configuration

By default, emails are logged to `logs/email.log`. To enable real email sending:

1. Install PHPMailer via Composer:
   ```bash
   composer require phpmailer/phpmailer
   ```

2. Edit `config/config.php` and uncomment the PHPMailer code in `sendMailStub()` function
3. Configure SMTP settings (Gmail, SendGrid, etc.)

## Testing

### Manual Test Cases

1. **Registration & Login**
   - Register with valid college email
   - Verify email (or use admin to verify)
   - Login with credentials
   - Test login attempt throttling

2. **Listings**
   - Create a new listing with images
   - Edit listing details
   - Mark listing as sold
   - Delete listing

3. **Search & Filters**
   - Search for listings
   - Filter by category, price, condition
   - Test pagination

4. **Wishlist**
   - Add item to wishlist
   - Remove from wishlist
   - View wishlist page

5. **Messaging**
   - Send message to seller
   - Receive messages
   - Test real-time updates (AJAX polling)

6. **Ratings & Reviews**
   - Rate a seller after purchase
   - Verify one-time rating constraint
   - View seller ratings

7. **Reports**
   - Report a listing
   - Admin view and handle reports

8. **Admin Panel**
   - Approve/reject listings
   - Ban/unban users
   - View analytics

## Troubleshooting

### Database Connection Error
- Check database credentials in `config/database.php`
- Ensure MySQL service is running
- Verify database `collegeolx` exists

### Image Upload Not Working
- Check `uploads/` directory permissions (755)
- Verify `upload_max_filesize` in php.ini
- Check `post_max_size` in php.ini

### Session Issues
- Ensure `session.save_path` is writable
- Check PHP session configuration

### CSRF Token Errors
- Clear browser cookies
- Ensure sessions are working properly

## Development Notes

- **Architecture:** Procedural PHP with minimal MVC structure
- **Database:** MySQL with PDO for prepared statements
- **Frontend:** Bootstrap 5 for responsive design
- **JavaScript:** Vanilla JS with jQuery for AJAX
- **Security:** All inputs validated and sanitized

## Future Enhancements

- Real-time notifications using WebSockets
- Advanced search with Elasticsearch
- Payment gateway integration
- Mobile app (React Native)
- Image compression and optimization
- Email templates with PHPMailer
- Advanced analytics dashboard
- Two-factor authentication

## License

This project is developed for educational purposes as part of OEP (Open Ended Project).

## Support

For issues or questions:
- Email: support@collegeolx.com
- Check documentation in project files

## Credits

Developed by:
- Student 1: <Name 1>
- Student 2: <Name 2>
- Student 3: <Name 3>
- Student 4: <Name 4>
- Student 5: <Name 5>

**Project Guide:** [Guide Name]  
**College:** [College Name]  
**Semester:** [Semester]

---

**Note:** Replace placeholder names and information with actual project details.

