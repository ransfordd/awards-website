# ATC Awards Website - Setup Guide

## Overview
This is a complete awards website system with:
- Public voting with email verification
- Nomination submission system
- Admin panel for management
- Multi-year support
- Dynamic content loading

## Installation Steps

### 1. Database Setup

Run the migration file to update your database schema:

```sql
-- Run this in your MySQL/MariaDB database
SOURCE db/migrations.sql;
```

Or manually execute the SQL commands in `db/migrations.sql`.

**Important:** The migration file uses MySQL syntax. If you encounter errors with `IF NOT EXISTS` in ALTER TABLE, you may need to modify the migration file or run it in parts.

### 2. Default Admin Credentials

The migration creates a default admin account:
- **Username:** `admin`
- **Password:** `admin123`

**⚠️ IMPORTANT: Change this password immediately after first login!**

To change the password, you can run this SQL:
```sql
UPDATE admin_credentials 
SET password_hash = '$2y$10$YOUR_NEW_HASH_HERE' 
WHERE username = 'admin';
```

Or use PHP's `password_hash()` function:
```php
echo password_hash('your_new_password', PASSWORD_DEFAULT);
```

### 3. Email Configuration

The system uses PHP's `mail()` function. For production, you should:
- Configure your server's mail settings
- Or integrate with an SMTP service (SendGrid, Mailgun, etc.)

Update the email sending code in:
- `api/vote.php` (verification emails)
- `api/nominate.php` (nomination confirmations)
- `api/admin/nominations.php` (approval/rejection emails)

### 4. File Permissions

Ensure the following directories are writable if you plan to add image uploads:
- `assets/img/uploads/` (create if needed)

### 5. Access the Admin Panel

1. Navigate to: `http://your-domain/admin/login.html`
2. Login with default credentials
3. Change your password immediately

## Features

### Public Features
- **Vote:** Users can vote for nominees (requires email verification)
- **Nominate:** Submit new nominations for review
- **View Nominees:** Browse all approved nominees
- **View Winners:** See announced winners by year

### Admin Features
- **Dashboard:** View statistics and top nominees
- **Manage Nominations:** Review and approve/reject nominations
- **Manage Nominees:** Add/edit nominees
- **Manage Categories:** Configure award categories
- **View Votes:** See all votes and statistics
- **Announce Winners:** Mark winners and make them public

## API Endpoints

### Public APIs
- `api/categories.php` - Get all categories
- `api/nominees.php` - Get nominees (supports filtering)
- `api/vote.php` - Submit a vote
- `api/verify-email.php` - Verify email for vote
- `api/nominate.php` - Submit a nomination
- `api/winners.php` - Get winners by year

### Admin APIs (require authentication)
- `api/admin/login.php` - Admin login/logout
- `api/admin/nominations.php` - Manage nominations
- `api/stats.php` - Get statistics

## Database Schema

### Main Tables
- `categories` - Award categories
- `nominees` - Approved nominees
- `votes` - User votes (with verification)
- `nominations` - Submitted nominations (pending approval)
- `winners` - Announced winners
- `admin_credentials` - Admin login credentials

## Workflow

### Voting Workflow
1. User votes on vote.html
2. System sends verification email
3. User clicks verification link
4. Vote is counted (verified = true)

### Nomination Workflow
1. User submits nomination on nominate.html
2. Nomination stored with status = 'pending'
3. Admin reviews in admin panel
4. Admin approves → Creates nominee entry
5. Admin rejects → Sends rejection email

### Winner Announcement Workflow
1. Admin views vote counts (hidden from public)
2. Admin marks winners in admin panel
3. Admin announces results (sets results_announced = true)
4. Winners appear on public winners page

## Security Notes

1. **Change default admin password** immediately
2. **Use HTTPS** in production
3. **Configure proper email** settings for verification
4. **Regular backups** of database
5. **Rate limiting** is implemented (24-hour limit per email/category)

## Troubleshooting

### Emails not sending
- Check PHP mail() configuration
- Check server mail logs
- Consider using SMTP instead of mail()

### Database errors
- Ensure all migrations are run
- Check database user permissions
- Verify foreign key constraints

### Admin login not working
- Check session configuration
- Verify admin_credentials table exists
- Check password hash format

## Next Steps

1. Run database migrations
2. Change admin password
3. Configure email settings
4. Test voting and nomination flows
5. Add your first categories and nominees
6. Customize styling as needed

## Support

For issues or questions, check:
- Database logs
- PHP error logs
- Browser console for frontend errors

