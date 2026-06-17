# Inventory Management System (IMS)

A complete, production-ready web-based inventory management system built with PHP 8+, MySQL, Bootstrap 5, and JavaScript.

## Features

### 🔐 Authentication
- Secure user registration and login
- Password hashing with bcrypt
- Session management with auto-logout
- Forgot password with token-based reset
- Role-based access control (Admin & User)

### 👨‍💼 Admin Module
- **Dashboard**: System overview with statistics
- **User Management**: Add, edit, delete, and manage user accounts
- **Inventory Monitoring**: View all users' inventory items
- **Search & Filter**: Search and filter inventory by user, category, and item name
- **Activity Logs**: Track all system activities
- **Reports**: Generate system-wide reports

### 👤 User Module
- **Dashboard**: Personal inventory overview
- **Inventory Management**: Add, update, and delete items
- **Stock Management**: Increase/decrease quantities with history tracking
- **Reports**: Generate and export inventory reports (CSV)
- **Low Stock Alerts**: Get notified when items are low in stock
- **Profile Management**: Update profile and change password

### 📊 Additional Features
- Responsive Bootstrap 5 design
- Real-time activity logging
- Inventory history tracking
- Category management
- Reorder level alerts
- CSV export functionality
- Mobile-friendly interface
- Data validation and security
- XSS and SQL injection protection

## System Requirements

- **PHP**: 8.0 or higher
- **MySQL**: 5.7 or higher
- **Web Server**: Apache/Nginx with mod_rewrite enabled
- **Browser**: Modern browser with JavaScript enabled

## Installation

### 1. Local Development (XAMPP/WAMP)

#### Step 1: Download and Setup XAMPP/WAMP
- Download XAMPP from https://www.apachefriends.org/
- Install to your preferred location
- Start Apache and MySQL from XAMPP Control Panel

#### Step 2: Clone/Download Project
```bash
# If using Git
git clone <repository-url> c:\xampp\htdocs\inventory
cd c:\xampp\htdocs\inventory

# Or manually extract the zip file to c:\xampp\htdocs\inventory
```

#### Step 3: Create Database
1. Open phpMyAdmin: http://localhost/phpmyadmin
2. Create new database named `inventory_management`
3. Import database schema:
   - Click on `inventory_management` database
   - Go to "Import" tab
   - Select `database/inventory.sql` file
   - Click Import

Alternatively, run SQL manually:
```bash
mysql -u root < database/inventory.sql
```

#### Step 4: Configure Database Connection
Edit `.env.php` file:
```php
putenv('DB_HOST=localhost');
putenv('DB_NAME=inventory_management');
putenv('DB_USER=root');
putenv('DB_PASS='); // Leave empty for XAMPP default
```

#### Step 5: Access Application
Open browser and navigate to:
```
http://localhost/inventory
```

### 2. Cloud Deployment (Vercel)

#### Prerequisites
- Vercel account (https://vercel.com)
- GitHub account with repository
- Cloud MySQL database (e.g., PlanetScale, AWS RDS)

#### Step 1: Push to GitHub
```bash
git init
git add .
git commit -m "Initial commit"
git remote add origin <your-github-repo-url>
git push -u origin main
```

#### Step 2: Update Environment Variables
Edit `.env.php` for cloud database:
```php
putenv('DB_HOST=your-cloud-db-host.com');
putenv('DB_NAME=inventory_management');
putenv('DB_USER=your_db_user');
putenv('DB_PASS=your_secure_password');
putenv('APP_ENV=production');
```

#### Step 3: Deploy to Vercel
1. Go to https://vercel.com/dashboard
2. Click "New Project"
3. Import GitHub repository
4. Configure environment variables in Vercel dashboard
5. Deploy

#### Step 4: Create Cloud Database
- Create MySQL database using PlanetScale, AWS RDS, or similar service
- Run `database/inventory.sql` on cloud database
- Update `.env.php` with cloud credentials

## Default Login Credentials

**Test accounts are pre-configured in the database:**

### Admin Account
- **Username**: `admin`
- **Password**: `Admin@123`

### User Account
- **Username**: `user1`
- **Password**: `User@123`

⚠️ **Important**: Change these credentials in production!

## Project Structure

```
inventory/
├── assets/
│   ├── css/
│   │   └── style.css          # Custom styling
│   ├── js/
│   │   └── script.js          # JavaScript functionality
│   └── images/
├── config/
│   └── database.php           # Database connection
├── includes/
│   ├── session.php            # Session management
│   ├── functions.php          # Utility functions
│   ├── header.php             # Common header
│   └── footer.php             # Common footer
├── auth/
│   ├── login.php              # Login page
│   ├── register.php           # Registration page
│   ├── logout.php             # Logout handler
│   ├── forgot_password.php    # Forgot password
│   └── reset_password.php     # Password reset
├── admin/
│   ├── dashboard.php          # Admin dashboard
│   ├── users.php              # User management
│   ├── inventory.php          # Inventory monitoring
│   ├── reports.php            # Admin reports
│   └── profile.php            # Admin profile
├── user/
│   ├── dashboard.php          # User dashboard
│   ├── inventory.php          # User inventory
│   ├── update_inventory.php   # Update quantities
│   ├── reports.php            # User reports
│   └── profile.php            # User profile
├── database/
│   └── inventory.sql          # Database schema
├── exports/                   # CSV export location
├── .env.php                   # Environment configuration
├── .gitignore                 # Git ignore file
├── vercel.json                # Vercel configuration
├── index.php                  # Main entry point
└── README.md                  # This file
```

## Database Schema

### Users Table
- `id` - Primary key
- `fullname` - User's full name
- `username` - Unique username
- `email` - User's email
- `password` - Hashed password
- `role` - 'admin' or 'user'
- `status` - 'active' or 'inactive'
- `reset_token` - Password reset token
- `reset_token_expiry` - Token expiration time

### Inventory Table
- `id` - Primary key
- `user_id` - Foreign key to users
- `category_id` - Foreign key to categories
- `item_name` - Item name
- `description` - Item description
- `quantity` - Current quantity
- `unit` - Unit of measurement
- `reorder_level` - Alert threshold

### Inventory History Table
- `id` - Primary key
- `inventory_id` - Foreign key
- `user_id` - Who made the change
- `old_quantity` - Previous quantity
- `new_quantity` - New quantity
- `action` - 'increase' or 'decrease'
- `notes` - Optional notes
- `date_updated` - Timestamp

### Categories Table
- `id` - Primary key
- `category_name` - Category name
- `description` - Category description

### Activity Logs Table
- `id` - Primary key
- `user_id` - User who performed action
- `action` - Action type
- `description` - Action details
- `ip_address` - User's IP
- `user_agent` - Browser info
- `created_at` - Timestamp

## Security Features

✅ **Implemented Security Measures:**
- Password hashing with bcrypt (`password_hash()`)
- SQL Injection prevention with PDO prepared statements
- XSS protection with `htmlspecialchars()`
- CSRF token validation (can be enhanced)
- Session timeout (30 minutes default)
- Role-based access control
- Activity logging
- Input sanitization

## Troubleshooting

### Issue: "Database connection failed"
**Solution:**
- Check MySQL is running in XAMPP Control Panel
- Verify database credentials in `.env.php`
- Ensure database `inventory_management` exists
- Check if PDO MySQL extension is enabled in `php.ini`

### Issue: "404 Not Found"
**Solution:**
- Ensure Apache mod_rewrite is enabled
- Check URL: should be `http://localhost/inventory/`
- Verify all files are in correct directory structure

### Issue: "Session expired" on every page
**Solution:**
- Check PHP session.save_path is writable
- Verify SESSION_TIMEOUT in `.env.php`
- Clear browser cookies and try again

### Issue: "File upload errors"
**Solution:**
- Ensure `/exports` folder is writable
- Check MAX_UPLOAD_SIZE in `.env.php`
- Verify PHP upload_max_filesize and post_max_size

## API Endpoints (for future expansion)

The system is structured to easily add REST API endpoints:
- `GET /api/inventory` - List inventory items
- `POST /api/inventory` - Create item
- `PUT /api/inventory/{id}` - Update item
- `DELETE /api/inventory/{id}` - Delete item
- `POST /api/auth/login` - User login
- `POST /api/auth/logout` - User logout

## Performance Optimization

- Database indexing on frequently queried columns
- PDO connection pooling
- CSS/JS minification in production
- DataTables for efficient large dataset handling
- Lazy loading for images

## Contributing

To contribute to this project:
1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit changes (`git commit -m 'Add AmazingFeature'`)
4. Push to branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## Version History

**v1.0.0** (Initial Release)
- Core authentication system
- Admin dashboard and user management
- User inventory management
- Report generation
- Mobile-responsive design
- Database schema and migrations

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support, email support@inventoryms.com or open an issue on GitHub.

## Authors

- **Development Team** - Initial work
- Contributors welcome!

## Acknowledgments

- Bootstrap 5 team for responsive framework
- DataTables for advanced table functionality
- Font Awesome for icons
- PHP community for excellent documentation

---

**Last Updated**: December 2024
**Status**: Production Ready
