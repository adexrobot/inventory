# Deployment Guide - Inventory Management System

Instructions for deploying IMS to production environments including Vercel, cPanel hosting, and cloud platforms.

## 📋 Pre-Deployment Checklist

- [ ] All tests passing locally
- [ ] Database backup created
- [ ] Environment variables configured
- [ ] SSL certificate ready (for production)
- [ ] Admin credentials changed from defaults
- [ ] File permissions set correctly
- [ ] Database optimized
- [ ] Error logs configured
- [ ] Backups scheduled
- [ ] Monitoring set up

---

## 🚀 Deployment to Vercel (Recommended for PHP)

### Prerequisites
- Vercel account (https://vercel.com)
- GitHub account
- Cloud MySQL database (PlanetScale, AWS RDS, DigitalOcean, etc.)

### Step 1: Prepare GitHub Repository

**Initialize Git:**
```bash
cd C:\xampp\htdocs\inventory
git init
git add .
git commit -m "Initial commit: Inventory Management System v1.0"
```

**Create GitHub Repository:**
1. Go to https://github.com/new
2. Name: `inventory-management-system`
3. Description: "Web-based inventory management system"
4. Choose: Private or Public
5. Initialize with README (uncheck - we have one)
6. Create repository

**Push to GitHub:**
```bash
git remote add origin https://github.com/yourusername/inventory-management-system.git
git branch -M main
git push -u origin main
```

### Step 2: Set Up Cloud Database

**Option A: PlanetScale (Recommended for Vercel)**

1. Go to https://planetscale.com
2. Sign up with GitHub
3. Create new database: `inventory-management`
4. Click "Connect" → Choose "PHP (PDO)"
5. Copy connection string
6. Create `main` branch (don't promote to production yet)

**Import Schema:**
```bash
# Download mysql client if needed
mysql -h <host> -u <user> -p<password> < database/inventory.sql

# Or use PlanetScale CLI:
pscale shell inventory-management main < database/inventory.sql
```

**Option B: AWS RDS**

1. Create RDS MySQL instance
2. Configure security groups to allow Vercel IPs
3. Create database: `inventory_management`
4. Create user with appropriate permissions
5. Run SQL schema

**Option C: DigitalOcean Database**

1. Create Managed Database cluster
2. Configure database: `inventory_management`
3. Create user with full privileges
4. Note connection details

### Step 3: Configure for Vercel

**Update `.env.php`:**
```php
// Use environment variables for sensitive data
putenv('DB_HOST=' . ($_ENV['DB_HOST'] ?? 'localhost'));
putenv('DB_NAME=' . ($_ENV['DB_NAME'] ?? 'inventory_management'));
putenv('DB_USER=' . ($_ENV['DB_USER'] ?? 'root'));
putenv('DB_PASS=' . ($_ENV['DB_PASS'] ?? ''));

putenv('APP_ENV=production');
putenv('APP_DEBUG=false');
putenv('SESSION_SECURE=true');
```

**Create `.env.example`:**
```php
<?php
// Example environment variables
// Copy to .env.php and fill with your values

putenv('DB_HOST=your-host.example.com');
putenv('DB_NAME=inventory_management');
putenv('DB_USER=username');
putenv('DB_PASS=password');
putenv('APP_ENV=production');
putenv('APP_DEBUG=false');
?>
```

**Update `.gitignore`:**
```
.env.php
.env
.env.local
.env.*.local
```

### Step 4: Deploy to Vercel

**Method 1: Vercel Dashboard**

1. Go to https://vercel.com/dashboard
2. Click "Add New..." → "Project"
3. Select "Continue with GitHub"
4. Find and import your repository
5. Select Framework: "Other"
6. Click "Deploy"

**Method 2: Vercel CLI**

```bash
npm install -g vercel
vercel login
vercel
```

### Step 5: Set Environment Variables in Vercel

1. Go to project settings
2. Go to "Environment Variables"
3. Add variables:
   ```
   DB_HOST: <your-planetscale-host>
   DB_NAME: inventory_management
   DB_USER: <your-username>
   DB_PASS: <your-password>
   APP_ENV: production
   APP_DEBUG: false
   SESSION_SECURE: true
   ```
4. Click "Save"
5. Redeploy with "Redeploy" button

### Step 6: Verify Deployment

1. Check Vercel deployment URL
2. Navigate to `/auth/login.php`
3. Try login with admin credentials
4. Check database connection works
5. Test admin dashboard
6. Test user functions

**If Issues Occur:**
```bash
# View deployment logs
vercel logs <project-name>

# Check function logs
vercel logs --tail
```

### Step 7: Set Up Custom Domain (Optional)

1. In Vercel Project Settings → Domains
2. Add your custom domain
3. Follow DNS configuration instructions
4. Wait for SSL certificate generation (24-48 hours)

---

## 🏢 Deployment to cPanel Hosting

### Step 1: Select Hosting Provider

Choose provider that supports:
- PHP 8.0+
- MySQL 5.7+
- SSH access
- At least 100MB disk space

Popular options: Bluehost, SiteGround, HostGator, etc.

### Step 2: Upload Files

**Via FTP:**
1. Download FileZilla or WinSCP
2. Connect using FTP credentials from host
3. Navigate to `/public_html/` or web root
4. Upload all files to `inventory/` folder

**Via SSH:**
```bash
sftp yourusername@yourhost.com
cd public_html
put -r inventory/
```

### Step 3: Create Database

**Via cPanel:**
1. Log in to cPanel
2. Go to "MySQL Databases"
3. Create database: `username_inventory`
4. Create user: `username_invmgmt`
5. Assign user to database with all privileges
6. Note: Database host is usually `localhost`

**Via SSH:**
```bash
mysql -u admin -p

CREATE DATABASE `username_inventory` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'username_invmgmt'@'localhost' IDENTIFIED BY 'strong_password';
GRANT ALL PRIVILEGES ON `username_inventory`.* TO 'username_invmgmt'@'localhost';
FLUSH PRIVILEGES;

USE `username_inventory`;
SOURCE inventory/database/inventory.sql;
```

### Step 4: Configure Environment

Edit `.env.php`:
```php
putenv('DB_HOST=localhost');
putenv('DB_NAME=username_inventory');
putenv('DB_USER=username_invmgmt');
putenv('DB_PASS=strong_password');
putenv('APP_ENV=production');
putenv('APP_DEBUG=false');
```

### Step 5: Set File Permissions

```bash
# Via SSH
chmod 644 .env.php
chmod 644 .htaccess
chmod 755 inventory/
chmod 755 uploads/
chmod 755 exports/
chmod 755 -R config/
chmod 755 -R includes/
```

### Step 6: Configure .htaccess

Create `.htaccess` in web root:
```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /inventory/
    
    # Redirect to HTTPS
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
    
    # Remove .php extension
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^(.+)$ index.php [QSA,L]
    
    # Protect sensitive files
    <FilesMatch "\.(env|sql|json|md|lock)$">
        Deny from all
    </FilesMatch>
</IfModule>
```

### Step 7: Set Up SSL

**Option 1: Free SSL (AutoSSL in cPanel)**
1. Go to cPanel → AutoSSL
2. Click "Install" for your domain
3. Wait for installation (usually automatic)

**Option 2: Let's Encrypt**
```bash
# Via SSH
# Most hosts support Let's Encrypt through cPanel
# Or use Certbot:
certbot certonly --webroot -w /home/username/public_html/inventory -d yourdomain.com
```

### Step 8: Enable HTTPS in Config

Edit `.env.php`:
```php
putenv('SESSION_SECURE=true');
putenv('FORCE_HTTPS=true');
```

Add to `config/database.php`:
```php
// Force HTTPS
if (empty($_SERVER['HTTPS']) && $_ENV['FORCE_HTTPS'] == 'true') {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    exit();
}
```

### Step 9: Test Deployment

1. Visit `https://yourdomain.com/inventory/`
2. Login with admin credentials
3. Test all features
4. Check error logs

---

## ☁️ Deployment to AWS

### Create EC2 Instance

```bash
# Launch Ubuntu 20.04 LTS instance
# Security group: Allow 80, 443, 22 (SSH)
# Create key pair for SSH access
```

### Install LAMP Stack

```bash
#!/bin/bash
sudo apt update
sudo apt install -y apache2 mysql-server php8.0 php8.0-mysql php8.0-gd php8.0-curl

# Enable Apache modules
sudo a2enmod rewrite
sudo a2enmod ssl

# Start services
sudo systemctl start apache2
sudo systemctl start mysql
sudo systemctl enable apache2
sudo systemctl enable mysql
```

### Deploy Application

```bash
cd /var/www/html
git clone <your-repo> inventory
cd inventory

# Configure database
mysql -u root -e "CREATE DATABASE inventory_management;"
mysql -u root inventory_management < database/inventory.sql

# Set permissions
sudo chown -R www-data:www-data /var/www/html/inventory
sudo chmod -R 755 inventory/
sudo chmod -R 777 inventory/uploads inventory/exports

# Configure environment
nano .env.php
```

### Configure SSL with Let's Encrypt

```bash
sudo apt install certbot python3-certbot-apache
sudo certbot --apache -d yourdomain.com
```

---

## 🔒 Production Security Hardening

### 1. Protect Sensitive Files

Create `.htaccess` in root:
```apache
<FilesMatch "\.(env|sql|json|lock|bak)$">
    Deny from all
</FilesMatch>

<DirectoryMatch "^/(database|config|includes|\.git)">
    Deny from all
</DirectoryMatch>
```

### 2. Update Credentials

```sql
-- Change default admin password
UPDATE users SET password = SHA2('YourNewPassword', 256) WHERE username = 'admin';

-- Or use proper hashing in PHP
UPDATE users SET password = '$2y$10$...' WHERE username = 'admin';
```

### 3. Configure Headers

Add to `config/database.php`:
```php
// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
header('Content-Security-Policy: default-src \'self\'');
```

### 4. Enable Error Logging

Edit `php.ini`:
```
display_errors = Off
log_errors = On
error_log = /var/log/php-errors.log
```

### 5. Database Backups

**Automated Daily Backup:**
```bash
#!/bin/bash
# backup.sh
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
mysqldump -u root -p$DB_PASS inventory_management > /backups/inventory_$TIMESTAMP.sql
gzip /backups/inventory_$TIMESTAMP.sql
```

Add to crontab:
```
0 2 * * * /root/backup.sh
```

### 6. Monitoring & Alerts

```php
// Add to critical functions
if (error_rate > threshold) {
    send_alert_email('admin@domain.com');
}
```

---

## 📊 Post-Deployment

### Monitoring

Set up monitoring for:
- Uptime monitoring (UptimeRobot, Pingdom)
- Performance monitoring (New Relic, DataDog)
- Security scanning (CloudFlare, Sucuri)
- Error tracking (Sentry, Rollbar)

### Maintenance

- **Weekly**: Check error logs
- **Monthly**: Review security updates
- **Quarterly**: Database optimization
- **Annually**: Security audit

### Updates

```bash
# Keep PHP/MySQL updated
sudo apt update
sudo apt upgrade

# Check PHP version
php -v

# Check MySQL version
mysql -V
```

---

## 🆘 Troubleshooting Deployment

### Issue: Database Connection Fails
```
Solution:
1. Verify connection string
2. Check user permissions
3. Ensure firewall allows access
4. Test connection: mysql -h host -u user -p
```

### Issue: Permission Denied
```
Solution:
sudo chown www-data:www-data /path/to/inventory
sudo chmod -R 755 /path/to/inventory
```

### Issue: SSL Certificate Error
```
Solution:
1. Verify domain points to server
2. Ensure firewall allows port 443
3. Renew certificate if expired
4. Check certificate chain
```

### Issue: Session Not Working
```
Solution:
1. Check session.save_path writable
2. Verify cookies enabled
3. Check session timeout settings
4. Clear browser cookies
```

---

## ✅ Deployment Checklist

- [ ] Database backed up
- [ ] All files uploaded
- [ ] .env.php configured
- [ ] Database created and schema imported
- [ ] File permissions set
- [ ] .htaccess configured
- [ ] SSL certificate installed
- [ ] Environment variables set
- [ ] Default credentials changed
- [ ] Monitoring enabled
- [ ] Error logging configured
- [ ] Backup schedule created
- [ ] Admin notified of go-live
- [ ] Performance tested
- [ ] Security audit passed

---

## 📞 Deployment Support

For deployment issues:
1. Check deployment logs
2. Review error messages
3. Verify credentials
4. Test individual components
5. Contact hosting support if needed

Last Updated: December 2024
