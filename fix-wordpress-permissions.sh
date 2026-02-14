#!/bin/bash

###############################################################################
# WordPress Permissions Fix Script
# For LearnDash site at learn.studentlanka.com
#
# This script fixes file and directory permissions for WordPress installations
# Common issues after migration include incorrect ownership and permissions
#
# USAGE:
#   1. Upload this script to your server
#   2. Make it executable: chmod +x fix-wordpress-permissions.sh
#   3. Run with sudo: sudo ./fix-wordpress-permissions.sh /path/to/wordpress
#
# Example:
#   sudo ./fix-wordpress-permissions.sh /var/www/html
#   sudo ./fix-wordpress-permissions.sh /home/username/public_html
###############################################################################

# Color codes for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Function to print colored output
print_status() {
    echo -e "${GREEN}[✓]${NC} $1"
}

print_error() {
    echo -e "${RED}[✗]${NC} $1"
}

print_warning() {
    echo -e "${YELLOW}[⚠]${NC} $1"
}

print_info() {
    echo -e "${YELLOW}[i]${NC} $1"
}

# Check if script is run as root
if [ "$EUID" -ne 0 ]; then
    print_error "Please run this script as root or with sudo"
    exit 1
fi

# Get WordPress installation path
if [ -z "$1" ]; then
    print_error "Please provide the WordPress installation path"
    echo "Usage: sudo $0 /path/to/wordpress"
    echo "Example: sudo $0 /var/www/html"
    exit 1
fi

WP_PATH="$1"

# Verify WordPress installation
if [ ! -f "$WP_PATH/wp-config.php" ]; then
    print_error "WordPress installation not found at $WP_PATH"
    print_error "wp-config.php does not exist in the specified directory"
    exit 1
fi

print_status "Found WordPress installation at: $WP_PATH"

# Detect web server user
print_info "Detecting web server user..."

WEB_USER=""
if id "www-data" &>/dev/null; then
    WEB_USER="www-data"
    WEB_GROUP="www-data"
elif id "apache" &>/dev/null; then
    WEB_USER="apache"
    WEB_GROUP="apache"
elif id "nginx" &>/dev/null; then
    WEB_USER="nginx"
    WEB_GROUP="nginx"
elif id "nobody" &>/dev/null; then
    WEB_USER="nobody"
    WEB_GROUP="nobody"
else
    print_warning "Could not automatically detect web server user"
    read -p "Enter web server user (e.g., www-data, apache, nginx): " WEB_USER
    WEB_GROUP="$WEB_USER"
fi

print_status "Using web server user: $WEB_USER:$WEB_GROUP"

# Ask for confirmation
print_warning "This script will:"
echo "  - Set ownership of all files to $WEB_USER:$WEB_GROUP"
echo "  - Set directory permissions to 755"
echo "  - Set file permissions to 644"
echo "  - Set wp-content/uploads to 755 (writable)"
echo "  - Set wp-config.php to 640 (secure)"
echo ""
read -p "Continue? (y/n): " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]; then
    print_error "Aborted by user"
    exit 1
fi

print_info "Starting permission fix..."

# Change ownership
print_info "Setting ownership to $WEB_USER:$WEB_GROUP..."
chown -R "$WEB_USER:$WEB_GROUP" "$WP_PATH"
if [ $? -eq 0 ]; then
    print_status "Ownership set successfully"
else
    print_error "Failed to set ownership"
    exit 1
fi

# Set directory permissions
print_info "Setting directory permissions to 755..."
find "$WP_PATH" -type d -exec chmod 755 {} \;
if [ $? -eq 0 ]; then
    print_status "Directory permissions set successfully"
else
    print_error "Failed to set directory permissions"
fi

# Set file permissions
print_info "Setting file permissions to 644..."
find "$WP_PATH" -type f -exec chmod 644 {} \;
if [ $? -eq 0 ]; then
    print_status "File permissions set successfully"
else
    print_error "Failed to set file permissions"
fi

# Special permissions for wp-config.php (more secure)
if [ -f "$WP_PATH/wp-config.php" ]; then
    print_info "Securing wp-config.php with 640 permissions..."
    chmod 640 "$WP_PATH/wp-config.php"
    print_status "wp-config.php secured"
fi

# Ensure uploads directory is writable
UPLOADS_DIR="$WP_PATH/wp-content/uploads"
if [ -d "$UPLOADS_DIR" ]; then
    print_info "Setting uploads directory permissions..."
    chmod 755 "$UPLOADS_DIR"
    find "$UPLOADS_DIR" -type d -exec chmod 755 {} \;
    find "$UPLOADS_DIR" -type f -exec chmod 644 {} \;
    print_status "Uploads directory permissions set"
else
    print_warning "Uploads directory not found, creating it..."
    mkdir -p "$UPLOADS_DIR"
    chown "$WEB_USER:$WEB_GROUP" "$UPLOADS_DIR"
    chmod 755 "$UPLOADS_DIR"
    print_status "Uploads directory created with correct permissions"
fi

# Create year/month subdirectories for current uploads if they don't exist
CURRENT_YEAR=$(date +%Y)
CURRENT_MONTH=$(date +%m)
CURRENT_UPLOAD_DIR="$UPLOADS_DIR/$CURRENT_YEAR/$CURRENT_MONTH"

if [ ! -d "$CURRENT_UPLOAD_DIR" ]; then
    print_info "Creating current upload directory: $CURRENT_YEAR/$CURRENT_MONTH..."
    mkdir -p "$CURRENT_UPLOAD_DIR"
    chown "$WEB_USER:$WEB_GROUP" "$CURRENT_UPLOAD_DIR"
    chmod 755 "$CURRENT_UPLOAD_DIR"
    print_status "Current upload directory created"
fi

# LearnDash specific directories
LEARNDASH_UPLOADS="$UPLOADS_DIR/learndash"
if [ -d "$LEARNDASH_UPLOADS" ]; then
    print_info "Setting LearnDash uploads directory permissions..."
    chmod 755 "$LEARNDASH_UPLOADS"
    find "$LEARNDASH_UPLOADS" -type d -exec chmod 755 {} \;
    find "$LEARNDASH_UPLOADS" -type f -exec chmod 644 {} \;
    print_status "LearnDash uploads directory permissions set"
else
    print_info "Creating LearnDash uploads directory..."
    mkdir -p "$LEARNDASH_UPLOADS"
    chown "$WEB_USER:$WEB_GROUP" "$LEARNDASH_UPLOADS"
    chmod 755 "$LEARNDASH_UPLOADS"
    print_status "LearnDash uploads directory created"
fi

# Ensure wp-content directories are writable
for dir in cache upgrade backup-db; do
    DIR_PATH="$WP_PATH/wp-content/$dir"
    if [ ! -d "$DIR_PATH" ]; then
        mkdir -p "$DIR_PATH"
        chown "$WEB_USER:$WEB_GROUP" "$DIR_PATH"
        chmod 755 "$DIR_PATH"
        print_status "Created $dir directory"
    fi
done

# Set .htaccess permissions if it exists
if [ -f "$WP_PATH/.htaccess" ]; then
    chmod 644 "$WP_PATH/.htaccess"
    print_status ".htaccess permissions set to 644"
fi

# Summary
echo ""
print_status "============================================"
print_status "Permission fix completed successfully!"
print_status "============================================"
echo ""
print_info "Summary:"
echo "  - All directories: 755"
echo "  - All files: 644"
echo "  - wp-config.php: 640"
echo "  - Uploads directory: 755 (writable)"
echo "  - LearnDash directory: 755 (writable)"
echo "  - Owner: $WEB_USER:$WEB_GROUP"
echo ""
print_warning "IMPORTANT: Test your WordPress site now!"
echo "  1. Try uploading an image in WordPress admin"
echo "  2. Check if LearnDash content works correctly"
echo "  3. Verify that themes and plugins can update"
echo ""
print_info "If you still have issues, run the diagnostic script:"
echo "  Upload wp-upload-diagnostic.php to your WordPress root"
echo "  Visit: https://learn.studentlanka.com/wp-upload-diagnostic.php?run=check"
echo ""

exit 0
