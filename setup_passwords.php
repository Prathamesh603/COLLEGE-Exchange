<?php
/**
 * Password Hash Generator
 * Run this script once to generate proper password hashes for the database
 * 
 * Usage: php setup_passwords.php
 */

echo "Password Hash Generator for CollegeOLX\n";
echo "=====================================\n\n";

$passwords = [
    'Admin@123' => 'Admin User',
    'User@123' => 'Regular Users'
];

foreach ($passwords as $password => $description) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "$description:\n";
    echo "Password: $password\n";
    echo "Hash: $hash\n\n";
}

echo "\nCopy these hashes to database/seed.sql\n";
echo "Or run: UPDATE users SET password_hash = 'HASH_HERE' WHERE email = 'EMAIL_HERE';\n";


