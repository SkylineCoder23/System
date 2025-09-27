# Installation Guide - Skyline Techworks

## Quick Setup (5 minutes)

### Step 1: Database Setup
1. Open phpMyAdmin or MySQL command line
2. Create a new database named `skyline_techworks`
3. Import the SQL file:
   - Go to phpMyAdmin → Import
   - Select `database/schema.sql`
   - Click "Go" to import

### Step 2: File Upload
1. Upload all files to your web server
2. Ensure proper permissions:
   ```bash
   chmod 755 skyline-techworks/
   chmod 644 skyline-techworks/*.php
   ```

### Step 3: Configuration
1. Edit `config/database.php` if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'skyline_techworks');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```

### Step 4: Access
1. Navigate to your domain in a web browser
2. Login with default credentials:
   - **Admin**: username `admin`, password `password`
   - **Team**: username `john.smith`, password `password`
   - **Client**: username `client1`, password `password`

## Default Users Created

| Role | Username | Password | Description |
|------|----------|----------|-------------|
| Admin | admin | password | Full system access |
| Team Member | john.smith | password | Senior Developer |
| Team Member | sarah.johnson | password | Project Manager |
| Team Member | mike.davis | password | UI/UX Designer |
| Client | client1 | password | TechCorp Solutions |
| Client | client2 | password | Innovate Solutions Inc |

## System Requirements

- PHP 7.4+
- MySQL 5.7+
- Web server (Apache/Nginx)
- 50MB disk space
- Modern web browser

## Troubleshooting

### Database Connection Issues
- Check database credentials
- Ensure MySQL service is running
- Verify database exists

### Permission Issues
- Set proper file permissions
- Check web server configuration
- Ensure PHP can write to session directory

### Login Issues
- Use exact credentials from table above
- Check if user account is active
- Clear browser cache and cookies

## Security Notes

- Change default passwords immediately
- Use HTTPS in production
- Regular database backups
- Keep system updated

## Support

For issues or questions:
1. Check the README.md file
2. Review error logs
3. Verify all requirements are met
