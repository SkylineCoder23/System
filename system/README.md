# Skyline Techworks - Tech Agency Management System

**"Innovating Beyond Limits"**

A comprehensive PHP + MySQL management system designed for tech agencies to manage clients, team members, projects, and track activities with role-based access control.

## 🚀 Features

### 🔐 Authentication & Authorization
- **Role-based access control** with three user types:
  - **Admin**: Full system access
  - **Team Members**: Manage assigned clients
  - **Clients**: View-only access to their information
- Secure login/logout system
- Password hashing with bcrypt
- CSRF protection
- Session management

### 👥 Client Management
- Add, edit, and delete clients
- Store comprehensive client information (company, contact, address)
- Assign clients to team members
- Client status tracking (Active, Inactive, Prospect)
- Search and filter capabilities

### 👨‍💼 Team Member Management
- Complete team member profiles
- Position and department tracking
- Salary and hire date management
- Team member assignment to clients
- Active/inactive status control

### 📊 Reports & Analytics
- Dashboard with key metrics
- Client and project statistics
- Team workload analysis
- Activity tracking and logging
- Monthly growth charts
- Status breakdowns

### 📝 Activity Logging
- Comprehensive activity tracking
- User action logging
- IP address and timestamp recording
- Searchable activity history
- Pagination support

### 🎨 Modern UI/UX
- **Bootstrap 5** responsive design
- Mobile-friendly interface
- Modern gradient design
- Interactive components
- Clean sidebar navigation
- Flash message system

## 🛠️ Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: Bootstrap 5, HTML5, CSS3, JavaScript
- **Icons**: Bootstrap Icons
- **Security**: CSRF protection, input sanitization, password hashing

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- phpMyAdmin (recommended for database management)

## 🚀 Installation

### 1. Database Setup
1. Create a new MySQL database named `skyline_techworks`
2. Import the database schema:
   ```sql
   -- Run the contents of database/schema.sql in phpMyAdmin or MySQL command line
   ```

### 2. File Setup
1. Upload all files to your web server directory
2. Ensure proper file permissions (755 for directories, 644 for files)
3. Update database configuration in `config/database.php` if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'skyline_techworks');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```

### 3. Access the System
1. Navigate to your domain/path in a web browser
2. Use the default login credentials:

## 🔑 Default Login Credentials

| Role | Username | Password | Access Level |
|------|----------|----------|--------------|
| Admin | admin | password | Full system access |
| Team Member | john.smith | password | Manage assigned clients |
| Client | client1 | password | View own information |

## 📁 Project Structure

```
skyline-techworks/
├── config/
│   ├── config.php          # Main configuration
│   ├── database.php         # Database connection
│   └── functions.php        # Utility functions
├── database/
│   └── schema.sql           # Database schema and sample data
├── includes/
│   ├── header.php           # Common header
│   └── footer.php           # Common footer
├── login.php                # Login page
├── logout.php               # Logout handler
├── dashboard.php            # Main dashboard
├── clients.php              # Client management
├── team.php                 # Team member management
├── profile.php              # User profile
├── reports.php              # Reports and analytics
├── settings.php             # System settings
├── activities.php           # Activity log
├── client-dashboard.php     # Client-specific dashboard
├── unauthorized.php         # Access denied page
└── README.md               # This file
```

## 🎯 User Roles & Permissions

### Admin
- ✅ Full system access
- ✅ Manage all clients
- ✅ Manage team members
- ✅ View reports and analytics
- ✅ System settings
- ✅ Activity monitoring

### Team Members
- ✅ View assigned clients
- ✅ Update client information
- ✅ Log activities
- ✅ View own profile
- ❌ Cannot access admin features

### Clients
- ✅ View own company information
- ✅ View assigned projects
- ✅ View project status
- ❌ Cannot modify any data

## 🔧 Configuration

### Database Configuration
Edit `config/database.php` to match your database settings:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'skyline_techworks');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

### Application Settings
Update `config/config.php` for application-specific settings:

```php
define('APP_NAME', 'Skyline Techworks');
define('APP_TAGLINE', 'Innovating Beyond Limits');
define('BASE_URL', 'http://your-domain.com/path/');
```

## 🎨 Customization

### Styling
- Modify CSS in `includes/header.php`
- Bootstrap 5 classes for responsive design
- Custom gradient themes
- Icon integration with Bootstrap Icons

### Functionality
- Add new user roles in `config/functions.php`
- Modify permissions in `canAccess()` function
- Extend activity logging in `logActivity()` function

## 🔒 Security Features

- **Password Security**: bcrypt hashing
- **CSRF Protection**: Token-based validation
- **Input Sanitization**: XSS prevention
- **SQL Injection Prevention**: Prepared statements
- **Session Security**: Secure session management
- **Access Control**: Role-based permissions

## 📊 Sample Data

The system includes sample data for testing:
- 1 Admin user
- 3 Team members with different roles
- 3 Client companies
- 3 Sample projects
- Activity logs
- System settings

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **Permission Denied**
   - Check file permissions (755 for directories, 644 for files)
   - Ensure web server has read access

3. **Login Issues**
   - Use default credentials provided
   - Check if user account is active
   - Verify session configuration

4. **Page Not Found**
   - Check web server configuration
   - Ensure proper URL rewriting
   - Verify file paths

## 📈 Performance Optimization

- **Database Indexing**: Optimized queries with proper indexes
- **Pagination**: Large datasets are paginated
- **Caching**: Session-based caching for user data
- **Responsive Design**: Mobile-optimized interface

## 🔄 Updates & Maintenance

### Regular Maintenance
- Monitor activity logs for system usage
- Update user passwords regularly
- Backup database regularly
- Review and clean old activities

### System Updates
- Keep PHP and MySQL updated
- Monitor security patches
- Regular code reviews
- Performance monitoring

## 📞 Support

For technical support or feature requests:
- Review the code documentation
- Check the activity logs for error tracking
- Monitor system performance through reports

## 📄 License

This project is created for educational and commercial use. Please ensure compliance with your local regulations and licensing requirements.

---

**Skyline Techworks** - *Innovating Beyond Limits* 🚀
