# QUICK START GUIDE - Inventory Management System

## 🚀 Fast Setup (5 minutes)

### 1. Import Database
```bash
# Open Command Prompt and navigate to your project
cd C:\xampp\htdocs\inventory system

# Import the database (assuming MySQL is running)
mysql -u root -p < database.sql
# Press Enter when prompted for password (default is blank)
```

### 2. Start XAMPP
- Open XAMPP Control Panel
- Click "Start" button for Apache and MySQL

### 3. Access Application
- Open browser: `http://localhost/inventory%20system/`
- Login with:
  - Username: `admin`
  - Password: `admin123`

---

## 📁 File Structure Created

```
✓ Database schema (database.sql)
✓ Configuration (includes/config.php)
✓ Core functions (includes/functions.php)
✓ Session management (includes/session.php)
✓ Templates (includes/header.php, includes/footer.php)
✓ Login system (login.php, logout.php)
✓ Dashboard (pages/dashboard.php)
✓ Placeholder pages (all other pages)
✓ Assets (CSS, JavaScript)
✓ Documentation (README.md)
```

---

## 🔐 Security Features Included

✅ CSRF Protection tokens
✅ Password hashing (bcrypt)
✅ Session management with timeout
✅ Role-based access control (Admin/Staff)
✅ Activity logging
✅ Input validation

---

## 📝 Next Implementation (Step by Step)

### Phase 1: Products Management
- [ ] List all products (with search/filter)
- [ ] Add new product
- [ ] Edit product
- [ ] Delete product (with validation)
- [ ] Product categories

### Phase 2: Stock Movements
- [ ] Stock IN transaction
- [ ] Stock OUT transaction
- [ ] Stock movement history
- [ ] Automatic stock update

### Phase 3: Sales Module
- [ ] Create sale (cart system)
- [ ] Payment method selection
- [ ] Automatic stock deduction
- [ ] Print delivery receipt

### Phase 4: Delivery Receipts
- [ ] Auto-generate DR numbers
- [ ] Receipt template design
- [ ] Print functionality
- [ ] Receipt history

### Phase 5: Reports & Analytics
- [ ] Low stock report
- [ ] Sales reports (daily/weekly/monthly)
- [ ] Activity log reports
- [ ] Export to CSV/PDF

### Phase 6: Admin Features
- [ ] User management
- [ ] User creation/editing
- [ ] Role assignment
- [ ] Settings page

---

## ⚙️ Configuration Notes

**Database Connection** (includes/config.php):
- Host: localhost
- User: root
- Password: (blank - default XAMPP)
- Database: inventory_system

**Timezone**: Asia/Manila (Philippines)

**Session Timeout**: 1 hour (3600 seconds)

**Default Admin User**:
- Username: admin
- Password: admin123 (hashed)

---

## 🔑 Important Notes

1. **Always escape user input**:
   ```php
   $input = htmlspecialchars($_POST['field']);
   // or
   $input = $conn->real_escape_string($_POST['field']);
   ```

2. **Always log activities**:
   ```php
   logActivity($username, 'ACTION_TYPE', $item_id, $item_name, $quantity, 'Details');
   ```

3. **Always use CSRF tokens in forms**:
   ```html
   <input type="hidden" name="csrf_token" value="<?php echo getCsrfToken(); ?>">
   ```

4. **Test both Admin and Staff roles** to ensure proper access control.

---

## 🐛 Troubleshooting

**"Connection failed" error:**
- Make sure MySQL is running
- Check database credentials in config.php

**"No such file or directory" error:**
- Ensure file paths are correct
- Check spacing in "inventory system" folder name

**Session not working:**
- Clear browser cookies
- Check if sessions folder has write permission

**Bootstrap/CSS not loading:**
- Clear browser cache (Ctrl+Shift+Delete)
- Check internet connection for CDN resources

---

## 📞 Testing Credentials

| User | Username | Password | Role |
|------|----------|----------|------|
| Admin | admin | admin123 | Admin |

*Additional users can be created through the Users page*

---

Ready to code! Let's build the next features! 🎯
