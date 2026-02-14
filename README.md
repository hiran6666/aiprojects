# AI Projects
This contains various AI implementation codes (apps)

## LearnDash WordPress Image Upload Fix

Tools and scripts to diagnose and fix image upload issues on LearnDash WordPress sites after migration.

### For Site: learn.studentlanka.com

This collection includes:

1. **wp-upload-diagnostic.php** - Comprehensive diagnostic tool
   - Upload to WordPress root directory
   - Visit: `https://yourdomain.com/wp-upload-diagnostic.php?run=check`
   - Identifies permissions, PHP settings, and configuration issues
   - DELETE after use for security!

2. **fix-wordpress-permissions.sh** - Automated permission fix script
   - Fixes file/directory ownership and permissions
   - Run via SSH: `sudo ./fix-wordpress-permissions.sh /path/to/wordpress`
   - Handles WordPress core, uploads, and LearnDash directories

3. **.htaccess-wordpress-upload-fix** - Optimized .htaccess configuration
   - Includes PHP upload limit settings
   - WordPress rewrite rules
   - Security hardening
   - Rename to `.htaccess` or merge with existing file

4. **LEARNDASH_UPLOAD_FIX_GUIDE.md** - Complete troubleshooting guide
   - Step-by-step solutions for common migration issues
   - LearnDash-specific fixes
   - Quick reference commands
   - Prevention best practices

### Quick Start

1. **Diagnose the issue:**
   ```bash
   # Upload wp-upload-diagnostic.php to your WordPress root
   # Visit in browser: https://learn.studentlanka.com/wp-upload-diagnostic.php?run=check
   ```

2. **Fix permissions (most common issue):**
   ```bash
   chmod +x fix-wordpress-permissions.sh
   sudo ./fix-wordpress-permissions.sh /var/www/html
   ```

3. **Update PHP limits:**
   - Use the provided .htaccess file or
   - Edit php.ini to increase upload_max_filesize and post_max_size

4. **Read the complete guide:**
   - See LEARNDASH_UPLOAD_FIX_GUIDE.md for detailed instructions

### Common Issues After WordPress Migration

- File permissions incorrect (80% of cases)
- PHP upload limits too low
- Upload directory path issues
- Missing upload directories
- LearnDash-specific upload problems
- Corrupted .htaccess file

All these issues are addressed by the tools in this repository.

---

## Other AI Projects

Additional AI implementation codes and apps will be added here. 
