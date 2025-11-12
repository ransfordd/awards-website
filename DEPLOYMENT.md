# Deployment Guide - ATC Awards Website

## Server Database Configuration

Your server database details:
- **Host:** `localhost` (usually)
- **Username:** `oceancybersite_atcawards`
- **Password:** `[%!S%Mod2gF`
- **Database:** `oceancybersite_atc-awards` (note the hyphen)

## Step-by-Step Deployment

### 1. Upload Files to Server

Upload all files to your server's public directory (usually `public_html` or `www`).

### 2. Configure Database Connection

1. **Edit `config.php`** (already created with your credentials):
   - The file is already configured with your database details
   - **IMPORTANT:** Update `BASE_URL` to your actual domain (e.g., `https://yourdomain.com`)
   - Update `SMTP_FROM_EMAIL` and `ADMIN_EMAIL` with your actual email addresses

2. **Verify the configuration:**
   ```php
   // In config.php, make sure these are correct:
   define('DB_HOST', 'localhost');
   define('DB_USER', 'oceancybersite_atcawards');
   define('DB_PASS', '[%!S%Mod2gF');
   define('DB_NAME', 'oceancybersite_atc-awards');
   define('BASE_URL', 'https://your-actual-domain.com'); // CHANGE THIS!
   ```

### 3. Set Up Database

**Option A: Using Migration Script (Recommended)**
1. Access via browser: `http://your-domain.com/db/migrate.php`
2. The script will create all necessary tables and columns
3. It will also create a default admin account:
   - Username: `admin`
   - Password: `admin123`
   - **⚠️ CHANGE THIS PASSWORD IMMEDIATELY!**

**Option B: Using phpMyAdmin**
1. Log into your hosting control panel (cPanel)
2. Open phpMyAdmin
3. Select your database: `oceancybersite_atc-awards`
4. Go to the "Import" tab
5. Upload and execute `db/migrations.sql`

### 4. Create Admin Account

If the migration didn't create an admin account, you can create one manually:

**Via SQL (in phpMyAdmin):**
```sql
INSERT INTO admin_credentials (username, password_hash) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
```

This creates an admin account with:
- Username: `admin`
- Password: `admin123`

**⚠️ IMPORTANT:** Change this password immediately after first login!

### 5. Configure Email Settings

The system uses PHP's `mail()` function by default. For production:

**Option A: Use PHP mail() (if your server supports it)**
- Update `SMTP_FROM_EMAIL` in `config.php` to a valid email on your domain
- Test email sending

**Option B: Use SMTP (Recommended for production)**
1. Update `config.php`:
   ```php
   define('SMTP_ENABLED', true);
   define('SMTP_HOST', 'smtp.your-domain.com');
   define('SMTP_PORT', 587);
   define('SMTP_USER', 'your-smtp-username');
   define('SMTP_PASS', 'your-smtp-password');
   ```
2. You'll need to update the email sending code in `api/vote.php`, `api/nominate.php`, and `api/admin/nominations.php` to use SMTP (PHPMailer recommended)

### 6. File Permissions

Ensure proper file permissions:
- PHP files: `644` or `755`
- Directories: `755`
- `config.php`: `600` or `644` (readable by web server, not publicly accessible)

### 7. Security Checklist

- [ ] `config.php` is configured with correct credentials
- [ ] `BASE_URL` is set to your actual domain
- [ ] Default admin password has been changed
- [ ] Email settings are configured
- [ ] HTTPS is enabled (if available)
- [ ] `.gitignore` excludes `config.php` (if using Git)

### 8. Test the Installation

1. **Test Database Connection:**
   - Visit any API endpoint (e.g., `api/categories.php`)
   - Should return JSON data, not errors

2. **Test Admin Login:**
   - Go to `http://your-domain.com/admin/login.html`
   - Login with default credentials
   - Change password immediately

3. **Test Public Pages:**
   - Homepage loads correctly
   - Categories page shows data
   - Vote page works
   - Nomination form submits

4. **Test Email:**
   - Submit a test vote
   - Check if verification email is received
   - If not, check server mail logs or configure SMTP

### 9. Post-Deployment

1. **Delete migration script** (optional, for security):
   - You can delete `db/migrate.php` after successful migration
   - Or keep it for future migrations

2. **Set up regular backups:**
   - Database backups (daily recommended)
   - File backups (weekly recommended)

3. **Monitor logs:**
   - PHP error logs
   - Server access logs
   - Email delivery logs

## Troubleshooting

### Database Connection Errors

**Error: "Access denied for user"**
- Check username and password in `config.php`
- Verify database user has proper permissions

**Error: "Unknown database"**
- Ensure database `oceancybersite_atc-awards` exists
- Check database name spelling (note the hyphen)

**Error: "Table doesn't exist"**
- Run the migration script: `db/migrate.php`
- Or import `db/migrations.sql` manually

### Email Not Sending

**On shared hosting:**
- PHP `mail()` may be disabled
- Contact your hosting provider
- Consider using SMTP instead

**SMTP Configuration:**
- Use your hosting provider's SMTP settings
- Or use a service like SendGrid, Mailgun, or Gmail SMTP

### Admin Login Issues

**"Invalid credentials"**
- Check if `admin_credentials` table exists
- Verify password hash is correct
- Try resetting admin password via SQL

## Support

If you encounter issues:
1. Check PHP error logs
2. Check database connection
3. Verify file permissions
4. Test API endpoints directly
5. Check browser console for frontend errors

## Notes

- The database name contains a hyphen (`oceancybersite_atc-awards`), which is handled automatically
- All SQL queries use backticks for table/database names to handle special characters
- The system falls back to localhost defaults if `config.php` doesn't exist (for development)

