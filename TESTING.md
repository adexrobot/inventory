# Testing Guide - Inventory Management System

Comprehensive testing procedures and test cases for the IMS application.

## 🧪 Testing Overview

This guide covers:
- Unit testing procedures
- Integration testing
- User acceptance testing
- Security testing
- Performance testing

## 🔑 Test Accounts

**Admin Account:**
- Username: `admin`
- Password: `Admin@123`
- Email: admin@inventory.local
- Role: Admin

**User Account:**
- Username: `user1`
- Password: `User@123`
- Email: john@example.com
- Role: User

---

## 1️⃣ Authentication Testing

### Test Case 1.1: User Registration
```
Steps:
1. Navigate to /auth/register.php
2. Enter valid details:
   - Full Name: Test User
   - Username: testuser
   - Email: test@example.com
   - Password: TestPass@123!
   - Confirm: TestPass@123!
3. Click "Create Account"

Expected Result:
✅ Redirect to login page
✅ Success message displayed
✅ User can log in with new credentials
```

### Test Case 1.2: Login with Valid Credentials
```
Steps:
1. Navigate to /auth/login.php
2. Enter admin / Admin@123
3. Click "Login"

Expected Result:
✅ Redirect to admin dashboard
✅ Session created
✅ Welcome message shows admin name
```

### Test Case 1.3: Login with Invalid Credentials
```
Steps:
1. Navigate to /auth/login.php
2. Enter admin / WrongPassword
3. Click "Login"

Expected Result:
✅ Stay on login page
✅ Error message: "Invalid username or password"
✅ No session created
```

### Test Case 1.4: Password Validation
```
Steps:
1. Go to registration page
2. Try passwords:
   - "test" (too short)
   - "test1234" (no uppercase)
   - "TEST1234" (no lowercase)
   - "Test1234" (no special char)
   - "Test@123" (valid)

Expected Result:
✅ Invalid passwords show specific error message
✅ Valid password is accepted
```

### Test Case 1.5: Forgot Password
```
Steps:
1. Click "Forgot Password?" on login
2. Enter registered email
3. Click "Send Reset Link"
4. Copy token from displayed link
5. Click link
6. Enter new password
7. Click "Reset Password"

Expected Result:
✅ Email validation works
✅ Reset token generated
✅ Password changed
✅ Can login with new password
```

### Test Case 1.6: Session Timeout
```
Steps:
1. Login to application
2. Wait 30+ minutes (or edit SESSION_TIMEOUT for testing)
3. Try to access dashboard

Expected Result:
✅ Session expires
✅ Redirected to login with timeout message
```

---

## 2️⃣ Admin Module Testing

### Test Case 2.1: Admin Dashboard
```
Steps:
1. Login as admin
2. Dashboard loads

Expected Result:
✅ Statistics cards display correctly
✅ Recent activities show
✅ Quick action buttons functional
✅ No errors in console
```

### Test Case 2.2: Add New User
```
Steps:
1. Go to User Management
2. Fill form:
   - Full Name: John Doe
   - Username: johndoe
   - Email: john@test.com
   - Password: SecurePass@123
   - Role: User
3. Click "Add User"

Expected Result:
✅ User added successfully
✅ Appears in user list
✅ Can login with credentials
✅ Has 'user' role assigned
```

### Test Case 2.3: Edit User
```
Steps:
1. Go to User Management
2. Click edit button on user
3. Change full name to "Jane Doe"
4. Change role to "Admin"
5. Click "Update User"

Expected Result:
✅ User updated successfully
✅ Changes appear in list
✅ User has new role
```

### Test Case 2.4: Delete User
```
Steps:
1. Go to User Management
2. Click delete button on non-admin user
3. Confirm deletion

Expected Result:
✅ User deleted successfully
✅ Removed from user list
✅ Cannot login with deleted account
```

### Test Case 2.5: Inventory Monitoring
```
Steps:
1. Go to Inventory Monitoring
2. Try filters:
   - Search by item name
   - Filter by user
   - Filter by category

Expected Result:
✅ Filters work correctly
✅ Results display accurately
✅ Table updates on filter change
```

---

## 3️⃣ User Module Testing

### Test Case 3.1: User Dashboard
```
Steps:
1. Login as user1
2. Dashboard loads

Expected Result:
✅ User statistics correct
✅ Recent items show
✅ Recent history displays
✅ Dashboard responsive
```

### Test Case 3.2: Add Inventory Item
```
Steps:
1. Go to My Inventory
2. Fill form:
   - Item Name: Laptop
   - Category: Electronics
   - Description: Dell Latitude
   - Quantity: 5
   - Unit: pieces
   - Reorder Level: 2
3. Click "Add Item"

Expected Result:
✅ Item added successfully
✅ Appears in inventory table
✅ Quantity correct
✅ Status shows "In Stock"
```

### Test Case 3.3: Low Stock Alert
```
Steps:
1. Add item with quantity 1 and reorder level 5
2. Go to inventory

Expected Result:
✅ Item shows "Low Stock" badge
✅ Dashboard shows count of low stock items
```

### Test Case 3.4: Update Inventory Quantity
```
Steps:
1. Go to "Update Stock"
2. Select item
3. Choose "Increase"
4. Enter 3
5. Add note: "Received shipment"
6. Click "Update Inventory"

Expected Result:
✅ Quantity increased by 3
✅ History recorded
✅ Dashboard reflects update
✅ Note saved
```

### Test Case 3.5: Decrease Quantity
```
Steps:
1. Go to "Update Stock"
2. Select item with quantity 5
3. Choose "Decrease"
4. Enter 6

Expected Result:
✅ Error shown: Cannot go below 0
✅ Quantity not changed
```

### Test Case 3.6: Export Report
```
Steps:
1. Go to Reports
2. Click "Export as CSV"

Expected Result:
✅ CSV file downloaded
✅ File name: inventory_report_YYYY-MM-DD.csv
✅ Data formatted correctly
✅ Can open in Excel
```

### Test Case 3.7: Delete Item
```
Steps:
1. Go to My Inventory
2. Click delete on item
3. Confirm

Expected Result:
✅ Item deleted
✅ Removed from list
✅ History cleared
```

---

## 4️⃣ Security Testing

### Test Case 4.1: SQL Injection Prevention
```
Steps:
1. Try login with: admin' OR '1'='1
2. Try search with: <script>alert('xss')</script>

Expected Result:
✅ No SQL injection
✅ Input sanitized
✅ No script execution
```

### Test Case 4.2: XSS Prevention
```
Steps:
1. Add item with name: <script>alert('xss')</script>
2. View inventory

Expected Result:
✅ Script not executed
✅ HTML encoded
✅ Displayed as text
```

### Test Case 4.3: CSRF Protection
```
Steps:
1. Login to app
2. Open browser console
3. Make CSRF attack attempt

Expected Result:
✅ Request denied
✅ Session protected
```

### Test Case 4.4: Access Control
```
Steps:
1. Login as user
2. Try to access /admin/dashboard.php
3. Try to access /admin/users.php

Expected Result:
✅ Access denied
✅ Redirected to dashboard
✅ Error message shown
```

### Test Case 4.5: Session Hijacking Prevention
```
Steps:
1. Get session ID from browser
2. Try using old session after logout

Expected Result:
✅ Session invalidated on logout
✅ Old session rejected
✅ Must login again
```

---

## 5️⃣ Data Integrity Testing

### Test Case 5.1: Database Relationships
```
Steps:
1. Delete category with items assigned
2. Try to delete admin user

Expected Result:
✅ Foreign key constraints work
✅ Category: either cascade or restrict
✅ Admin: cannot delete self
✅ No orphaned records
```

### Test Case 5.2: Quantity Consistency
```
Steps:
1. Add item with 10 units
2. Decrease by 3
3. Increase by 5
4. Check history

Expected Result:
✅ Final quantity: 12
✅ History shows both changes
✅ Calculations correct
✅ Audit trail complete
```

---

## 6️⃣ Performance Testing

### Test Case 6.1: Dashboard Load Time
```
Steps:
1. Open admin dashboard
2. Measure load time
3. Monitor resource usage

Expected Result:
✅ Loads in < 2 seconds
✅ CPU usage < 20%
✅ Memory usage reasonable
```

### Test Case 6.2: Large Dataset
```
Steps:
1. Add 1000+ items
2. Search/filter items
3. Generate report

Expected Result:
✅ Performs smoothly
✅ DataTables loads incrementally
✅ No timeouts
✅ Report generates < 5 seconds
```

### Test Case 6.3: Concurrent Users
```
Steps:
1. Simulate 10 concurrent logins
2. Each user performs operations
3. Monitor database locks

Expected Result:
✅ No crashes
✅ Operations complete
✅ Minimal locking
```

---

## 7️⃣ Browser Compatibility

Test on:
- ✅ Chrome (latest)
- ✅ Firefox (latest)
- ✅ Safari (latest)
- ✅ Edge (latest)
- ✅ Mobile browsers

### Mobile Testing
```
Steps:
1. Access via mobile device
2. Test all features
3. Check responsive layout

Expected Result:
✅ Responsive design works
✅ Touch buttons functional
✅ No horizontal scrolling
✅ All features accessible
```

---

## 📋 Test Results Template

```
Test Date: ___________
Tester: ___________
Environment: ___________
Browser: ___________

Test Case ID | Description | Status | Notes
-------------|-------------|--------|-------
1.1          | User Registration | ✅ PASS | 
1.2          | Valid Login | ✅ PASS |
...

Total Tests: ___
Passed: ___
Failed: ___
Blocked: ___

Critical Issues: ___________
Recommendations: ___________
Sign-off: ___________
```

---

## 🐛 Bug Reporting Template

```
Bug ID: ___________
Title: ___________
Severity: Critical / High / Medium / Low
Priority: High / Medium / Low

Steps to Reproduce:
1. 
2. 
3. 

Expected Result:
___________

Actual Result:
___________

Screenshots/Logs:
___________

Environment:
- Browser: ___________
- OS: ___________
- PHP Version: ___________

Assigned To: ___________
Status: Open / In Progress / Fixed / Verified
```

---

## ✅ Pre-Release Checklist

- [ ] All test cases passed
- [ ] No critical bugs
- [ ] No security vulnerabilities
- [ ] Performance acceptable
- [ ] Documentation complete
- [ ] Default credentials changed
- [ ] Error handling tested
- [ ] Edge cases handled
- [ ] Cross-browser tested
- [ ] Mobile responsive verified
- [ ] Backup tested
- [ ] Recovery procedure tested
- [ ] Monitoring enabled
- [ ] Logs configured
- [ ] README reviewed

---

Last Updated: December 2024
