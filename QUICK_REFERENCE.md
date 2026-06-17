# 🚀 Quick Reference Guide - IMS

Fast lookup for common tasks and commands.

---

## 📍 Important URLs

### Local (XAMPP)
```
Main App:     http://localhost/inventory
PhpMyAdmin:   http://localhost/phpmyadmin
Apache Info:  http://localhost
```

### After Deployment
```
Vercel:       https://your-project.vercel.app
Custom:       https://yourdomain.com/inventory
```

---

## 🔑 Default Credentials

| Role | Username | Password | Email |
|------|----------|----------|-------|
| Admin | admin | Admin@123 | admin@inventory.local |
| User | user1 | User@123 | john@example.com |

> ⚠️ **CHANGE THESE IMMEDIATELY IN PRODUCTION!**

---

## 📁 File Structure Reference

```
inventory/
├── auth/               → Login, Register, Password Reset
├── admin/              → Admin Dashboard & Management
├── user/               → User Dashboard & Inventory
├── config/             → Database Connection
├── includes/           → Shared Functions & Session
├── assets/             → CSS, JavaScript, Images
├── database/           → SQL Schema
├── exports/            → CSV/Report Exports
└── [config files]      → .env.php, vercel.json, etc.
```

---

## 🎯 Common Tasks

### Start Local Development
```bash
# XAMPP
1. Open XAMPP Control Panel
2. Click "Start" Apache
3. Click "Start" MySQL
4. Open http://localhost/inventory
```

### Create New Database
```bash
# Via phpMyAdmin
1. http://localhost/phpmyadmin
2. Click "+ New"
3. Name: inventory_management
4. Collation: utf8mb4_unicode_ci
5. Click Create
6. Import database/inventory.sql
```

### Add New Admin User
```bash
# Via phpMyAdmin
1. Go to users table
2. Insert new row
3. Set role = 'admin'
4. Hash password with PHP or bcrypt
```

### Reset Demo Data
```bash
# Via phpMyAdmin
1. Drop all tables in database
2. Re-import database/inventory.sql
```

### Change Default Password
```bash
# For admin user
UPDATE users 
SET password = '$2y$10$...[hashed_password]...' 
WHERE username = 'admin';
```

---

## 🔧 Configuration Quick Reference

### .env.php Keys

| Key | Default | Purpose |
|-----|---------|---------|
| DB_HOST | localhost | Database server |
| DB_NAME | inventory_management | Database name |
| DB_USER | root | Database user |
| DB_PASS | (empty) | Database password |
| APP_ENV | development | Environment |
| APP_DEBUG | true | Debug mode |
| SESSION_TIMEOUT | 30 | Minutes |
| SESSION_SECURE | false | HTTPS only |
| MAX_UPLOAD_SIZE | 5242880 | Bytes |

---

## 🔐 Security Quick Checklist

- [ ] Changed default admin password
- [ ] Set APP_ENV=production
- [ ] Set APP_DEBUG=false
- [ ] Configured HTTPS/SSL
- [ ] Set strong SECRET_KEY
- [ ] Reviewed file permissions
- [ ] Configured backups
- [ ] Set up monitoring
- [ ] Tested access control
- [ ] Reviewed error logs

---

## 🚨 Troubleshooting Quick Fixes

| Problem | Solution |
|---------|----------|
| "Database connection failed" | Check MySQL running, verify .env.php |
| "404 Not Found" | Verify URL path, check mod_rewrite |
| Login not working | Check admin user in database, verify password hash |
| Session expires immediately | Check session.save_path permissions |
| CSS not loading | Check asset path in header.php |
| JavaScript errors | Check console, verify jQuery/Bootstrap loaded |

---

## 📊 Database Quick Commands

### View Structure
```sql
USE inventory_management;
SHOW TABLES;
DESCRIBE users;
DESCRIBE inventory;
```

### Common Queries

**Get User Count:**
```sql
SELECT COUNT(*) FROM users;
```

**Get Total Inventory:**
```sql
SELECT SUM(quantity) FROM inventory;
```

**Get Low Stock Items:**
```sql
SELECT * FROM inventory 
WHERE quantity <= reorder_level;
```

**Get User Activity:**
```sql
SELECT * FROM activity_logs 
ORDER BY created_at DESC 
LIMIT 10;
```

**Reset User Password:**
```sql
UPDATE users 
SET password = '$2y$10$...' 
WHERE id = 1;
```

---

## 🛠️ PHP Functions Quick Reference

### From functions.php

**Validation:**
```php
validateEmail($email)           // Returns true/false
validatePassword($pass)         // Returns array with status
usernameExists($username)       // Check if user exists
emailExists($email)             // Check if email exists
```

**Security:**
```php
sanitizeInput($input)           // XSS prevention
hashPassword($password)         // Create hash
verifyPassword($input, $hash)   // Verify password
generateToken()                 // Create random token
```

**Logging:**
```php
logActivity($user_id, $action, $description)
```

**User Data:**
```php
getUserById($id)                // Get user by ID
getUserByUsername($username)    // Get user by username
```

**Navigation:**
```php
redirect($url, $flash_msg)      // Redirect with message
```

---

## 🌐 JavaScript Quick Reference

### From script.js

**DataTables:**
```javascript
// Initialized on all data tables automatically
// Configuration: 10 items per page, responsive
```

**Toast Notifications:**
```javascript
showToast('Message', 'success')  // Types: success, error, warning, info
```

**Form Validation:**
```javascript
validateForm(formId)             // Returns true/false
```

**CSV Export:**
```javascript
exportTableToCSV(tableId, filename)
```

**AJAX:**
```javascript
ajaxRequest(url, method, data, callback)
```

---

## 📱 Responsive Breakpoints

```css
Desktop:    1200px+ (sidebar visible)
Tablet:     768px - 1199px
Mobile:     < 768px (full width)
```

---

## 🚀 Deployment Quick Commands

### Push to GitHub
```bash
git add .
git commit -m "Description"
git push origin main
```

### MySQL Backup
```bash
mysqldump -u root -p inventory_management > backup.sql
```

### MySQL Restore
```bash
mysql -u root -p inventory_management < backup.sql
```

### Change File Permissions (Linux/Mac)
```bash
chmod 644 .env.php
chmod 755 uploads/
chmod -R 755 config/ includes/
```

---

## 📝 Key File Descriptions

| File | Purpose |
|------|---------|
| index.php | Entry point, role-based redirect |
| .env.php | Configuration & credentials |
| config/database.php | Database connection |
| includes/session.php | Session management |
| includes/functions.php | Utility functions |
| includes/header.php | Common header & nav |
| includes/footer.php | Common footer & scripts |
| assets/css/style.css | All styling |
| assets/js/script.js | JavaScript utilities |

---

## 🔄 Typical User Flows

### Admin Workflow
```
Login → Dashboard → Users/Inventory/Reports → Profile → Logout
```

### User Workflow
```
Login → Dashboard → Add Item → Update Stock → Reports → Logout
```

### Public Workflow
```
Register → Confirm Email → Login → Use System
```

---

## 📞 Getting Help

### Check Documentation
1. README.md - Overview
2. SETUP.md - Installation
3. DEPLOYMENT.md - Production
4. TESTING.md - Testing

### Debug Issues
1. Check browser console (F12)
2. Check PHP error logs
3. Check MySQL error logs
4. Check .env.php configuration

### Common Error Messages

| Message | Cause | Fix |
|---------|-------|-----|
| "Database connection failed" | MySQL not running or wrong credentials | Start MySQL, check .env.php |
| "Access Denied" | Not logged in or insufficient role | Login and verify role |
| "404 Not Found" | File doesn't exist or path wrong | Check URL path |
| "Session expired" | Session timeout reached | Login again |

---

## ⏱️ Performance Tips

- Database queries are indexed
- Images should be optimized
- CSS/JS are minifiable
- Consider caching for reports
- Monitor database query time
- Use DataTables pagination
- Enable GZIP compression

---

## 🔐 Security Best Practices

- ✅ Always use HTTPS in production
- ✅ Change default passwords
- ✅ Keep PHP/MySQL updated
- ✅ Use strong session secrets
- ✅ Monitor activity logs
- ✅ Regular backups
- ✅ Enable WAF if available
- ✅ Review error logs regularly

---

## 📊 Database Relationships

```
users
  ├─→ inventory
  ├─→ inventory_history  
  └─→ activity_logs

categories
  └─→ inventory

inventory
  └─→ inventory_history
```

---

## 🎯 Version Info

- **Version**: 1.0.0
- **PHP Required**: 8.0+
- **MySQL Required**: 5.7+
- **Bootstrap**: 5.3.0
- **jQuery**: 3.6.0
- **DataTables**: 1.13.4
- **Font Awesome**: 6.4.0

---

## ✅ Pre-Deployment Checklist Items

```
Security:
☐ Changed default passwords
☐ Reviewed .env.php
☐ Set APP_DEBUG=false
☐ Configured SESSION_SECURE
☐ Set up backups

Performance:
☐ Database indexed
☐ CSS/JS optimized
☐ Error handling tested
☐ Load time acceptable

Functionality:
☐ All pages load
☐ Forms submit correctly
☐ Database queries work
☐ Reports generate
☐ CSV export works
```

---

Last Updated: December 2024

**Status**: ✅ PRODUCTION READY

For detailed information, see full documentation files.
