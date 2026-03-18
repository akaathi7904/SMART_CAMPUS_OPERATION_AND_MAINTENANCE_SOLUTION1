# Forge Project - Simple Role-Based Ticket System

Quick start:

1. Place the `webapp` folder in your webserver document root (for XAMPP on Windows: `C:/xampp/htdocs/webapp`).
2. Edit `config.php` to match your MySQL credentials.
3. Open this URL once in your browser to create the database and a sample admin user:

```
http://localhost/webapp/setup.php
```

Admin credentials created: `admin@gmail.com` / `admin123`.

4. Visit `http://localhost/webapp/` to login.

Pages of interest:
- `index.php` - Login page
- `setup.php` - Creates database, tables and sample admin
- `admin_dashboard.php` - Admin landing page
- `admin_users.php` - Add/View/Delete users
- `student_dashboard.php` - Student landing page + view tickets
- `create_ticket.php` - Raise a ticket (student)
- `technician_dashboard.php` - Technician view of assigned tickets
- `designer_dashboard.php` - Designer view of assigned tickets
- `tickets.php` - Admin view of all tickets
- `assign_ticket.php` - Admin assign tickets
- `update_ticket.php` - Update ticket status
- `logout.php` - Logout

Notes:
- Passwords use PHP `password_hash` and `password_verify`.
- This is a simple demo. For production, enable HTTPS and tighten config.
# SMART_CAMPUS_OPERATION_AND_MAINTENANCE_SOLUTION1
