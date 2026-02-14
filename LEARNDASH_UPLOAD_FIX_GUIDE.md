# LearnDash Image Upload Fix Guide

## For: learn.studentlanka.com
## Issue: Difficulty uploading images after site migration

This guide provides step-by-step solutions for fixing image upload issues in WordPress LearnDash sites after migration to new hosting.

---

## Table of Contents

1. [Quick Diagnosis](#quick-diagnosis)
2. [Common Causes](#common-causes)
3. [Step-by-Step Solutions](#step-by-step-solutions)
4. [LearnDash Specific Issues](#learndash-specific-issues)
5. [Prevention & Best Practices](#prevention--best-practices)

---

## Quick Diagnosis

### Fastest Way to Diagnose

1. **Upload the diagnostic script:**
   - Upload `wp-upload-diagnostic.php` to your WordPress root directory
   - Visit: `https://learn.studentlanka.com/wp-upload-diagnostic.php?run=check`
   - This will show you exactly what's wrong
   - **DELETE the file immediately after use for security!**

2. **Check browser console:**
   - Open browser developer tools (F12)
   - Try to upload an image
   - Look for errors in the Console tab

3. **Check WordPress debug log:**
   - Edit `wp-config.php` and add:
     ```php
     define('WP_DEBUG', true);
     define('WP_DEBUG_LOG', true);
     define('WP_DEBUG_DISPLAY', false);
     ```
   - Try uploading again
   - Check `/wp-content/debug.log` for errors

---

## Common Causes

After WordPress migration, image upload issues are typically caused by:

### 1. **File Permissions** (Most Common - 80% of cases)
- Upload directory not writable by web server
- Wrong ownership (files owned by wrong user)
- Incorrect permission values (should be 755 for directories, 644 for files)

### 2. **PHP Upload Limits** (15% of cases)
- `upload_max_filesize` too low
- `post_max_size` too low
- `memory_limit` insufficient
- `max_execution_time` too short

### 3. **Path Issues** (5% of cases)
- Upload path in database still points to old server
- Missing upload directories
- Incorrect `UPLOADS` constant in wp-config.php

### 4. **.htaccess Problems**
- Missing or corrupted .htaccess file
- Blocking file uploads
- Incorrect RewriteBase

### 5. **LearnDash Specific**
- Old LearnDash version incompatibility
- LearnDash upload directories missing
- Plugin conflicts after migration

---

## Step-by-Step Solutions

### Solution 1: Fix File Permissions (START HERE)

This is the most common issue and easiest to fix.

#### Method A: Using the automated script (Recommended)

```bash
# 1. Upload fix-wordpress-permissions.sh to your server via FTP/SSH
# 2. Connect via SSH and run:

chmod +x fix-wordpress-permissions.sh
sudo ./fix-wordpress-permissions.sh /path/to/wordpress

# Example paths:
# sudo ./fix-wordpress-permissions.sh /var/www/html
# sudo ./fix-wordpress-permissions.sh /home/username/public_html
```

#### Method B: Manual commands via SSH

```bash
# Replace /var/www/html with your WordPress path
# Replace www-data with your web server user (could be apache, nginx, nobody)

cd /var/www/html

# Set ownership
sudo chown -R www-data:www-data .

# Set directory permissions
sudo find . -type d -exec chmod 755 {} \;

# Set file permissions
sudo find . -type f -exec chmod 644 {} \;

# Secure wp-config.php
sudo chmod 640 wp-config.php

# Ensure uploads is writable
sudo chmod 755 wp-content/uploads
sudo find wp-content/uploads -type d -exec chmod 755 {} \;
sudo find wp-content/uploads -type f -exec chmod 644 {} \;

# Create current month directory if missing
YEAR=$(date +%Y)
MONTH=$(date +%m)
sudo mkdir -p wp-content/uploads/$YEAR/$MONTH
sudo chown www-data:www-data wp-content/uploads/$YEAR/$MONTH
sudo chmod 755 wp-content/uploads/$YEAR/$MONTH
```

#### Method C: Using cPanel File Manager

1. Log into cPanel
2. Go to File Manager
3. Navigate to `public_html/wp-content/uploads`
4. Select the `uploads` folder
5. Click "Permissions" or "Change Permissions"
6. Set to `755` (or check: Read/Write/Execute for owner, Read/Execute for group and others)
7. Check "Recurse into subdirectories"
8. Click "Change Permissions"

### Solution 2: Increase PHP Upload Limits

#### Method A: Edit .htaccess (Easiest)

Add these lines to your `.htaccess` file (or use the provided `.htaccess-wordpress-upload-fix` file):

```apache
<IfModule mod_php7.c>
php_value upload_max_filesize 64M
php_value post_max_size 64M
php_value max_execution_time 300
php_value max_input_time 300
php_value memory_limit 256M
</IfModule>

<IfModule mod_php8.c>
php_value upload_max_filesize 64M
php_value post_max_size 64M
php_value max_execution_time 300
php_value max_input_time 300
php_value memory_limit 256M
</IfModule>
```

#### Method B: Edit php.ini (More Permanent)

If you have access to `php.ini`:

```ini
upload_max_filesize = 64M
post_max_size = 64M
memory_limit = 256M
max_execution_time = 300
max_input_time = 300
```

After editing, restart your web server:
```bash
sudo systemctl restart apache2
# OR
sudo systemctl restart nginx
```

#### Method C: cPanel (MultiPHP INI Editor)

1. Log into cPanel
2. Go to "MultiPHP INI Editor"
3. Select your domain
4. Set:
   - `upload_max_filesize` = 64M
   - `post_max_size` = 64M
   - `memory_limit` = 256M
5. Click "Apply"

### Solution 3: Fix Upload Path Issues

#### Check and fix database upload paths:

```sql
-- Connect to your database via phpMyAdmin or MySQL command line
-- Replace 'wp_' with your actual table prefix if different

-- Check current upload path
SELECT option_name, option_value
FROM wp_options
WHERE option_name = 'upload_path'
   OR option_name = 'upload_url_path';

-- If upload_path contains old domain or wrong path, update:
UPDATE wp_options
SET option_value = 'wp-content/uploads'
WHERE option_name = 'upload_path';

-- If upload_url_path contains old domain, update:
UPDATE wp_options
SET option_value = 'https://learn.studentlanka.com/wp-content/uploads'
WHERE option_name = 'upload_url_path';
```

#### Update WordPress admin settings:

1. Log into WordPress admin
2. Go to **Settings → Media**
3. Check "Store uploads in this folder" field
4. It should be empty or set to `wp-content/uploads`
5. If it contains an absolute path from old server, clear it
6. Click "Save Changes"

### Solution 4: Regenerate .htaccess

If your `.htaccess` is missing or corrupted:

1. **Backup current .htaccess** (if it exists)
2. **Use the provided file:** Rename `.htaccess-wordpress-upload-fix` to `.htaccess`

   OR regenerate via WordPress:

3. Log into WordPress admin
4. Go to **Settings → Permalinks**
5. Click "Save Changes" (don't change anything, just save)
6. This will regenerate the `.htaccess` file

### Solution 5: Create Missing Directories

```bash
# Via SSH
cd /path/to/wordpress

# Create upload directories
mkdir -p wp-content/uploads
mkdir -p wp-content/uploads/$(date +%Y)/$(date +%m)
mkdir -p wp-content/uploads/learndash
mkdir -p wp-content/cache
mkdir -p wp-content/upgrade

# Set ownership
sudo chown -R www-data:www-data wp-content/uploads
sudo chown -R www-data:www-data wp-content/cache
sudo chown -R www-data:www-data wp-content/upgrade

# Set permissions
sudo chmod 755 wp-content/uploads
sudo chmod 755 wp-content/cache
sudo chmod 755 wp-content/upgrade
```

---

## LearnDash Specific Issues

### Issue 1: Old LearnDash Plugin Version

**Symptoms:**
- Image uploads work in regular posts but not in LearnDash courses/lessons
- LearnDash media library issues

**Solution:**

1. **Check LearnDash version:**
   - WordPress Admin → Plugins
   - Look for "LearnDash LMS"
   - Note the version number

2. **Update if old:**
   - If version is below 3.0, it's very old
   - If version is below 4.0, consider updating
   - Download latest from your LearnDash account
   - Upload via WordPress Admin → Plugins → Add New → Upload Plugin

3. **Backup first!**
   ```bash
   # Backup database
   mysqldump -u username -p database_name > backup_$(date +%Y%m%d).sql

   # Backup WordPress files
   tar -czf wordpress_backup_$(date +%Y%m%d).tar.gz /path/to/wordpress
   ```

### Issue 2: LearnDash Upload Directory Missing

LearnDash often stores uploads in a separate directory:

```bash
# Create LearnDash upload directory
mkdir -p wp-content/uploads/learndash
mkdir -p wp-content/uploads/learndash/assignments
mkdir -p wp-content/uploads/learndash/essays

# Set permissions
sudo chown -R www-data:www-data wp-content/uploads/learndash
sudo chmod 755 wp-content/uploads/learndash
```

### Issue 3: LearnDash Database Tables

After migration, check if LearnDash tables exist:

```sql
-- Show all LearnDash tables
SHOW TABLES LIKE 'wp_learndash%';

-- If tables are missing, you may need to:
-- 1. Deactivate LearnDash plugin
-- 2. Reactivate it (this recreates tables)
```

### Issue 4: LearnDash Settings Reset

After migration, check LearnDash settings:

1. WordPress Admin → LearnDash LMS → Settings
2. Check "Course Settings" → "Course Builder Shared Steps"
3. Verify "Upload Settings" if available
4. Save settings even if nothing changed

---

## Prevention & Best Practices

### Before Migration (Next Time)

1. **Document current settings:**
   ```bash
   # Save PHP info
   php -i > php_info_old_server.txt

   # Save permissions
   find /path/to/wordpress -printf '%m %p\n' > permissions_backup.txt
   ```

2. **Export database properly:**
   - Use WP-CLI or phpMyAdmin
   - Note table prefix
   - Do search-replace for domain change

3. **Backup everything:**
   - Files: `tar -czf wordpress_backup.tar.gz /path/to/wordpress`
   - Database: `mysqldump -u user -p database > backup.sql`

### After Migration Checklist

- [ ] Fix file permissions
- [ ] Update php.ini or .htaccess for upload limits
- [ ] Update wp-config.php with new database credentials
- [ ] Run search-replace on database for old domain URLs
- [ ] Regenerate .htaccess (Settings → Permalinks → Save)
- [ ] Test image upload in Media Library
- [ ] Test image upload in LearnDash course/lesson
- [ ] Check all LearnDash functionality
- [ ] Update DNS if needed
- [ ] Set up SSL certificate
- [ ] Enable caching after everything works

### Useful Commands Reference

```bash
# Find web server user
ps aux | grep -E 'apache|httpd|nginx' | grep -v grep | head -1

# Check current PHP version
php -v

# Check PHP modules
php -m

# Find WordPress installation
find /var /home -name wp-config.php 2>/dev/null

# Check disk space
df -h

# Check upload directory permissions
ls -la /path/to/wordpress/wp-content/uploads

# Test file creation in uploads
sudo -u www-data touch /path/to/wordpress/wp-content/uploads/test.txt
```

---

## Troubleshooting Specific Errors

### Error: "Unable to create directory wp-content/uploads/YYYY/MM"

**Cause:** Permissions issue

**Fix:**
```bash
sudo chown -R www-data:www-data /path/to/wordpress/wp-content/uploads
sudo chmod 755 /path/to/wordpress/wp-content/uploads
```

### Error: "The uploaded file exceeds the upload_max_filesize directive"

**Cause:** PHP upload limit too low

**Fix:** See Solution 2 above (Increase PHP Upload Limits)

### Error: "The uploaded file exceeds the MAX_FILE_SIZE directive"

**Cause:** Form limit or PHP limit

**Fix:**
1. Check .htaccess for upload limits
2. Increase `post_max_size` in php.ini

### Error: "HTTP Error" when uploading

**Cause:** Multiple possible causes

**Fix:**
1. Check if GD library is installed: `php -m | grep -i gd`
2. If not: `sudo apt-get install php-gd` (Ubuntu/Debian)
3. Restart web server
4. Try smaller image file
5. Check error logs: `/var/log/apache2/error.log` or `/var/log/nginx/error.log`

### Error: "Image upload failed" (LearnDash specific)

**Cause:** LearnDash plugin issue

**Fix:**
1. Deactivate all plugins except LearnDash
2. Test upload
3. If works, reactivate plugins one by one to find conflict
4. Update LearnDash to latest version
5. Check LearnDash settings for upload restrictions

---

## Quick Reference: File Locations

```
WordPress Root/
├── .htaccess                          (Web server config)
├── wp-config.php                      (WordPress config - permissions: 640)
├── wp-content/
│   ├── uploads/                       (Main upload directory - 755)
│   │   ├── 2026/                      (Year - 755)
│   │   │   └── 02/                    (Month - 755)
│   │   └── learndash/                 (LearnDash uploads - 755)
│   ├── plugins/
│   │   └── sfwd-lms/                  (LearnDash plugin)
│   └── themes/
└── wp-admin/
```

---

## Getting Help

If none of these solutions work:

1. **Run the diagnostic script** (`wp-upload-diagnostic.php?run=check`)
2. **Check server error logs:**
   - Apache: `/var/log/apache2/error.log`
   - Nginx: `/var/log/nginx/error.log`
   - PHP: `/var/log/php-fpm/error.log`
3. **Check WordPress debug log:** `/wp-content/debug.log`
4. **Contact hosting support** with diagnostic results

---

## Security Notes

- Always backup before making changes
- Delete diagnostic script after use
- Set wp-config.php to 640 (not 644)
- Don't set permissions to 777 (security risk!)
- Keep WordPress and plugins updated
- Use SSL (HTTPS) for your site

---

## Quick Win Checklist

Try these in order for fastest resolution:

1. ✅ Run `fix-wordpress-permissions.sh` script
2. ✅ Add PHP upload limits to `.htaccess`
3. ✅ Create missing upload directories
4. ✅ Clear browser cache and try again
5. ✅ Regenerate permalinks (Settings → Permalinks → Save)
6. ✅ Run diagnostic script to confirm fix
7. ✅ Test upload in Media Library
8. ✅ Test upload in LearnDash course

---

**Last Updated:** February 2026
**For Site:** learn.studentlanka.com
**WordPress + LearnDash Migration Issues**
