# Setup Guide - Inventory Management System

Complete step-by-step setup instructions for local development and production deployment.

## ✅ Prerequisites

- XAMPP (Apache + MySQL + PHP) or similar local server
- MySQL 5.7+
- PHP 8.0+
- Modern web browser
- Git (for version control)
- Text editor (VS Code, Sublime Text, etc.)

## 🚀 Quick Start (5 minutes)

### Step 1: Download & Extract
1. Download XAMPP from https://www.apachefriends.org/
2. Install to default location
3. Extract inventory system to `C:\xampp\htdocs\inventory\`

### Step 2: Start Services
1. Open XAMPP Control Panel
2. Click "Start" for Apache and MySQL
3. Wait for green indicators

### Step 3: Create Database
1. Open browser: `http://localhost/phpmyadmin`
2. Click "New" → Create database `inventory_management` (UTF-8 encoding)
3. Select the database
4. Click "Import" tab
5. Choose `inventory/database/inventory.sql`
6. Click Import

### Step 4: Access Application
1. Open: `http://localhost/inventory`
2. Login with: admin / Admin@123
3. Start using!

---

## 📋 Detailed Local Setup

### 1. Install XAMPP

**Windows:**
```
1. Download: https://www.apachefriends.org/download.html
2. Double-click installer
3. Choose installation path (recommend C:\xampp)
4. Select Apache, MySQL, PHP components
5. Complete installation
```

**Mac:**
```
1. Download DMG file
2. Drag XAMPP folder to Applications
3. Run XAMPP manager from Applications
```

**Linux:**
```bash
wget https://sourceforge.net/projects/xampp/files/XAMPP%20Linux/...
tar xvzf xampp-linux-x64-...tar.gz -C /opt/
```

### 2. Start Apache & MySQL

**XAMPP Control Panel:**
- Click "Start" next to Apache
- Click "Start" next to MySQL
- Wait for both to show "Running"

**Verify:**
- Open `http://localhost` - should see XAMPP dashboard
- If port 80 is in use, change Apache port in httpd.conf

### 3. Download Project

**Option A: Git Clone**
```bash
cd C:\xampp\htdocs
git clone <repository-url> inventory
cd inventory
```

**Option B: Manual Download**
1. Download ZIP file
2. Extract to `C:\xampp\htdocs\inventory\`
3. Rename folder to `inventory` if needed

### 4. Configure Database

**Create Database:**
1. Open `http://localhost/phpmyadmin`
2. Login (default: user=root, password=empty)
3. Click "+ New" in left sidebar
4. Database name: `inventory_management`
5. Collation: `utf8mb4_unicode_ci`
6. Click "Create"

**Import Schema:**
1. Click on `inventory_management` database
2. Click "Import" tab
3. Click "Choose File"
4. Select `database/inventory.sql`
5. Click "Import"

**Verify Tables:**
```sql
SHOW TABLES;
-- Should list:
-- activity_logs
-- categories
-- inventory
-- inventory_history
-- users
```

### 5. Configure Environment

Edit `.env.php`:
```php
// Database Configuration
putenv('DB_HOST=localhost');
putenv('DB_NAME=inventory_management');
putenv('DB_USER=root');
putenv('DB_PASS=');  // Empty for XAMPP

// Application Settings
putenv('APP_ENV=development');
putenv('APP_DEBUG=true');
```

### 6. Verify Installation

**Test Database Connection:**
1. Access: `http://localhost/inventory`
2. Should redirect to login page
3. Try login: admin / Admin@123
4. Should see admin dashboard

**Common Issues:**
```
Error: "Database connection failed"
→ Check MySQL is running
→ Verify credentials in .env.php
→ Ensure PDO MySQL extension enabled

Error: "404 Not Found"
→ Check mod_rewrite enabled in Apache
→ Verify correct URL: http://localhost/inventory
```

### 7. Create New Admin Account (Optional)

**Method 1: PhpMyAdmin**
1. Open `http://localhost/phpmyadmin`
2. Go to `inventory_management` → `users` table
3. Click "Insert" tab
4. Fill in form:
   - fullname: Your Name
   - username: yourusername
   - email: your@email.com
   - password: [use password_hash() function]
   - role: admin
   - status: active

**Method 2: Registration Page**
1. Go to `http://localhost/inventory/auth/register.php`
2. Create account
3. Use PhpMyAdmin to change role to 'admin'

### 8. Reset Demo Data (Optional)

**To restore demo data:**
1. In PhpMyAdmin, select all tables
2. Click "Drop" to delete all tables
3. Re-import `database/inventory.sql`
4. This restores default admin/user1 accounts

---

## 🔧 Troubleshooting

### Apache Won't Start
```
Issue: "Apache could not be started"
Solution:
1. Check if port 80 is already in use (netstat -ano | findstr :80)
2. Kill process using port 80
3. Or change Apache port in httpd.conf
4. Or use different port like 8080
```

### MySQL Won't Start
```
Issue: "MySQL Error"
Solution:
1. Check if another MySQL instance is running
2. Delete ibdata1 file in data folder (last resort)
3. Reinstall MySQL from XAMPP
4. Check MySQL logs for errors
```

### Database Import Failed
```
Issue: "SQL error during import"
Solution:
1. Verify MySQL is running
2. Check database encoding is UTF-8
3. Try importing smaller chunks
4. Check file size isn't too large
5. Manually create tables using SQL scripts
```

### Login Not Working
```
Issue: "Invalid username or password"
Solution:
1. Verify user exists in database
2. Check password hashing is correct
3. Try demo accounts: admin / Admin@123
4. Check user status is 'active'
5. Clear browser cookies
```

### Session Expires Immediately
```
Issue: "Session timeout on every page"
Solution:
1. Check PHP session.save_path is writable
2. Verify SESSION_TIMEOUT in .env.php
3. Check PHP error logs
4. Increase timeout value
5. Clear browser cache
```

---

## 📊 Test Data

Default accounts created by `inventory.sql`:

**Admin Account**
- Username: `admin`
- Password: `Admin@123`
- Email: admin@inventory.local

**User Account**
- Username: `user1`
- Password: `User@123`
- Email: john@example.com

**Sample Categories**
- Electronics
- Office Supplies
- Furniture
- Raw Materials
- Finished Goods
- Packaging

---

## 🔐 Security Checklist

Before going live, complete:

- [ ] Change all default passwords
- [ ] Configure APP_ENV=production
- [ ] Disable APP_DEBUG
- [ ] Set up HTTPS/SSL certificate
- [ ] Configure file permissions (644 for files, 755 for folders)
- [ ] Set strong SECRET_KEY
- [ ] Enable database backups
- [ ] Review .htaccess rules
- [ ] Set up WAF (Web Application Firewall)
- [ ] Enable CORS if needed

---

## 📝 Development Tips

**Enable Debug Mode:**
Edit `.env.php`:
```php
putenv('APP_DEBUG=true');
```

**View Error Logs:**
```
PHP errors: C:\xampp\apache\logs\error.log
MySQL errors: C:\xampp\mysql\data\*.err
```

**Use phpMyAdmin for Database:**
```
Access: http://localhost/phpmyadmin
Manage tables, run queries, export data
```

**VS Code Debugging:**
1. Install PHP Debug extension
2. Configure launch.json
3. Set breakpoints
4. Debug through browser

---

## 🎓 Learning Resources

- PHP: https://www.php.net/manual/
- MySQL: https://dev.mysql.com/doc/
- Bootstrap 5: https://getbootstrap.com/docs/5.0/
- PDO: https://www.php.net/manual/en/book.pdo.php
- Security: https://owasp.org/www-project-top-ten/

---

## ✨ Next Steps

After successful setup:

1. **Explore Features**
   - Test admin dashboard
   - Create inventory items
   - Try user reports
   - Test role-based access

2. **Customize**
   - Modify CSS styling
   - Add your logo
   - Customize email templates
   - Extend functionality

3. **Deploy**
   - Follow DEPLOYMENT.md guide
   - Set up cloud database
   - Configure production environment

---

**Need Help?**
- Check README.md for overview
- Review inline code comments
- Check browser console for JS errors
- Use phpMyAdmin for database issues

Last Updated: December 2024
