<?php
/**
 * WordPress Image Upload Diagnostic Tool
 * Upload this file to your WordPress root directory and access it via browser
 * Example: https://learn.studentlanka.com/wp-upload-diagnostic.php
 *
 * This script checks common issues with WordPress image uploads after migration
 */

// Security check - remove this file after use
if (!isset($_GET['run'])) {
    die('Add ?run=check to the URL to execute this diagnostic script. DELETE THIS FILE AFTER USE FOR SECURITY!');
}

echo "<!DOCTYPE html><html><head><title>WordPress Upload Diagnostic</title>";
echo "<style>body{font-family:Arial,sans-serif;margin:20px;background:#f5f5f5;}";
echo ".section{background:white;padding:20px;margin:10px 0;border-radius:5px;box-shadow:0 2px 4px rgba(0,0,0,0.1);}";
echo ".pass{color:green;font-weight:bold;}.fail{color:red;font-weight:bold;}.warn{color:orange;font-weight:bold;}";
echo "h2{border-bottom:2px solid #0073aa;padding-bottom:10px;}";
echo "pre{background:#f0f0f0;padding:10px;overflow-x:auto;border-left:3px solid #0073aa;}";
echo "</style></head><body>";
echo "<h1>WordPress Upload Diagnostic Report</h1>";
echo "<p><strong>Site:</strong> " . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'Unknown') . "</p>";
echo "<p><strong>Time:</strong> " . date('Y-m-d H:i:s') . "</p>";

$issues = [];
$fixes = [];

// 1. Check PHP Upload Settings
echo "<div class='section'><h2>1. PHP Upload Configuration</h2>";
$upload_max = ini_get('upload_max_filesize');
$post_max = ini_get('post_max_size');
$memory_limit = ini_get('memory_limit');
$max_execution = ini_get('max_execution_time');

echo "<table border='1' cellpadding='5' style='border-collapse:collapse;width:100%;'>";
echo "<tr><th>Setting</th><th>Value</th><th>Status</th></tr>";

echo "<tr><td>upload_max_filesize</td><td>$upload_max</td><td>";
if (return_bytes($upload_max) < 10485760) { // Less than 10MB
    echo "<span class='warn'>⚠ LOW</span>";
    $issues[] = "upload_max_filesize is only $upload_max (recommended: at least 10M)";
    $fixes[] = "Increase upload_max_filesize in php.ini or .htaccess";
} else {
    echo "<span class='pass'>✓ OK</span>";
}
echo "</td></tr>";

echo "<tr><td>post_max_size</td><td>$post_max</td><td>";
if (return_bytes($post_max) < 10485760) {
    echo "<span class='warn'>⚠ LOW</span>";
    $issues[] = "post_max_size is only $post_max (recommended: at least 10M)";
    $fixes[] = "Increase post_max_size in php.ini or .htaccess";
} else {
    echo "<span class='pass'>✓ OK</span>";
}
echo "</td></tr>";

echo "<tr><td>memory_limit</td><td>$memory_limit</td><td>";
if (return_bytes($memory_limit) < 67108864) { // Less than 64MB
    echo "<span class='warn'>⚠ LOW</span>";
    $issues[] = "memory_limit is only $memory_limit (recommended: at least 128M for WordPress)";
} else {
    echo "<span class='pass'>✓ OK</span>";
}
echo "</td></tr>";

echo "<tr><td>max_execution_time</td><td>{$max_execution}s</td><td><span class='pass'>✓ OK</span></td></tr>";
echo "</table></div>";

// 2. Check WordPress Upload Directory
echo "<div class='section'><h2>2. WordPress Upload Directory</h2>";

// Try to load WordPress
$wp_load_paths = [
    __DIR__ . '/wp-load.php',
    __DIR__ . '/../wp-load.php',
    __DIR__ . '/../../wp-load.php',
];

$wp_loaded = false;
foreach ($wp_load_paths as $wp_load) {
    if (file_exists($wp_load)) {
        require_once $wp_load;
        $wp_loaded = true;
        break;
    }
}

if ($wp_loaded) {
    $upload_dir = wp_upload_dir();

    echo "<table border='1' cellpadding='5' style='border-collapse:collapse;width:100%;'>";
    echo "<tr><th>Property</th><th>Value</th><th>Status</th></tr>";

    // Check base directory
    $basedir = $upload_dir['basedir'];
    echo "<tr><td>Upload Base Dir</td><td>$basedir</td><td>";
    if (is_dir($basedir)) {
        echo "<span class='pass'>✓ EXISTS</span>";
    } else {
        echo "<span class='fail'>✗ NOT FOUND</span>";
        $issues[] = "Upload directory does not exist: $basedir";
        $fixes[] = "Create directory: mkdir -p $basedir";
    }
    echo "</td></tr>";

    // Check writable
    echo "<tr><td>Writable</td><td>$basedir</td><td>";
    if (is_writable($basedir)) {
        echo "<span class='pass'>✓ WRITABLE</span>";
    } else {
        echo "<span class='fail'>✗ NOT WRITABLE</span>";
        $issues[] = "Upload directory is not writable: $basedir";
        $fixes[] = "Fix permissions: chmod 755 $basedir (or 775 if needed)";
        $fixes[] = "Fix ownership: chown www-data:www-data $basedir (adjust user/group as needed)";
    }
    echo "</td></tr>";

    // Check permissions
    $perms = substr(sprintf('%o', fileperms($basedir)), -4);
    echo "<tr><td>Permissions</td><td>$perms</td><td>";
    if ($perms >= '0755') {
        echo "<span class='pass'>✓ OK</span>";
    } else {
        echo "<span class='warn'>⚠ CHECK</span>";
        $issues[] = "Upload directory permissions are $perms (may need to be 755 or 775)";
    }
    echo "</td></tr>";

    // URL check
    $baseurl = $upload_dir['baseurl'];
    echo "<tr><td>Upload Base URL</td><td>$baseurl</td><td>";
    if (strpos($baseurl, 'http') === 0) {
        echo "<span class='pass'>✓ OK</span>";
    } else {
        echo "<span class='fail'>✗ INVALID</span>";
        $issues[] = "Upload URL may be incorrect: $baseurl";
    }
    echo "</td></tr>";

    // Check current upload directory
    $path = $upload_dir['path'];
    echo "<tr><td>Current Month Dir</td><td>$path</td><td>";
    if (is_dir($path) && is_writable($path)) {
        echo "<span class='pass'>✓ OK</span>";
    } else {
        echo "<span class='warn'>⚠ NEEDS ATTENTION</span>";
        if (!is_dir($path)) {
            $issues[] = "Current upload directory doesn't exist: $path";
        } elseif (!is_writable($path)) {
            $issues[] = "Current upload directory not writable: $path";
            $fixes[] = "Fix permissions: chmod 755 $path";
        }
    }
    echo "</td></tr>";

    echo "</table>";

    // Show error if any
    if ($upload_dir['error']) {
        echo "<p><span class='fail'>✗ ERROR:</span> " . $upload_dir['error'] . "</p>";
        $issues[] = "WordPress upload_dir error: " . $upload_dir['error'];
    }
} else {
    echo "<p><span class='fail'>✗ Could not load WordPress</span></p>";
    echo "<p>Make sure this script is in your WordPress root directory.</p>";
}

echo "</div>";

// 3. Check .htaccess
echo "<div class='section'><h2>3. .htaccess Configuration</h2>";
$htaccess_path = __DIR__ . '/.htaccess';
if (file_exists($htaccess_path)) {
    echo "<p><span class='pass'>✓ .htaccess file exists</span></p>";
    $htaccess_content = file_get_contents($htaccess_path);

    // Check for upload restrictions
    if (stripos($htaccess_content, 'php_value upload_max_filesize') !== false) {
        echo "<p><span class='pass'>✓ Upload size configured in .htaccess</span></p>";
    } else {
        echo "<p><span class='warn'>⚠ Upload size not configured in .htaccess</span></p>";
        $fixes[] = "Consider adding PHP upload settings to .htaccess";
    }

    // Check for RewriteBase issues
    if (stripos($htaccess_content, 'RewriteBase') !== false) {
        preg_match('/RewriteBase\s+(.+)/i', $htaccess_content, $matches);
        if ($matches) {
            echo "<p>RewriteBase is set to: <code>" . trim($matches[1]) . "</code></p>";
        }
    }

    echo "<details><summary>View .htaccess content</summary>";
    echo "<pre>" . htmlspecialchars($htaccess_content) . "</pre>";
    echo "</details>";
} else {
    echo "<p><span class='warn'>⚠ .htaccess file not found</span></p>";
    $fixes[] = "Create .htaccess file or regenerate permalinks in WordPress admin";
}
echo "</div>";

// 4. Check wp-config.php for upload constants
echo "<div class='section'><h2>4. WordPress Configuration</h2>";
$wp_config_path = __DIR__ . '/wp-config.php';
if (file_exists($wp_config_path)) {
    $wp_config = file_get_contents($wp_config_path);

    echo "<table border='1' cellpadding='5' style='border-collapse:collapse;width:100%;'>";
    echo "<tr><th>Constant</th><th>Status</th></tr>";

    // Check for common constants
    $constants = [
        'WP_MEMORY_LIMIT',
        'WP_MAX_MEMORY_LIMIT',
        'UPLOADS',
        'WP_DEBUG'
    ];

    foreach ($constants as $constant) {
        echo "<tr><td>$constant</td><td>";
        if (strpos($wp_config, $constant) !== false) {
            if (defined($constant)) {
                echo "<span class='pass'>✓ Defined: " . constant($constant) . "</span>";
            } else {
                echo "<span class='pass'>✓ Present in config</span>";
            }
        } else {
            echo "<span class='warn'>⚠ Not defined</span>";
        }
        echo "</td></tr>";
    }

    echo "</table>";
} else {
    echo "<p><span class='fail'>✗ wp-config.php not found</span></p>";
}
echo "</div>";

// 5. LearnDash specific checks
echo "<div class='section'><h2>5. LearnDash Plugin Check</h2>";
if ($wp_loaded) {
    $plugins = get_option('active_plugins');
    $learndash_found = false;
    $learndash_version = 'Unknown';

    foreach ($plugins as $plugin) {
        if (strpos($plugin, 'learndash') !== false || strpos($plugin, 'sfwd') !== false) {
            $learndash_found = true;
            echo "<p><span class='pass'>✓ LearnDash plugin found:</span> $plugin</p>";

            // Try to get version
            $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin);
            if (!empty($plugin_data['Version'])) {
                $learndash_version = $plugin_data['Version'];
                echo "<p>Version: <strong>$learndash_version</strong></p>";

                // Check if version is old
                if (version_compare($learndash_version, '3.0', '<')) {
                    echo "<p><span class='warn'>⚠ WARNING:</span> LearnDash version is quite old. Consider updating.</p>";
                    $issues[] = "LearnDash plugin version $learndash_version is outdated";
                    $fixes[] = "Update LearnDash to the latest compatible version";
                }
            }
        }
    }

    if (!$learndash_found) {
        echo "<p><span class='fail'>✗ LearnDash plugin not found in active plugins</span></p>";
        $issues[] = "LearnDash plugin is not active";
        $fixes[] = "Activate LearnDash plugin from WordPress admin";
    }

    // Check LearnDash upload directory
    $ld_upload_dir = $basedir . '/learndash';
    if (is_dir($ld_upload_dir)) {
        echo "<p><span class='pass'>✓ LearnDash upload directory exists:</span> $ld_upload_dir</p>";
        if (is_writable($ld_upload_dir)) {
            echo "<p><span class='pass'>✓ LearnDash upload directory is writable</span></p>";
        } else {
            echo "<p><span class='fail'>✗ LearnDash upload directory is NOT writable</span></p>";
            $issues[] = "LearnDash upload directory is not writable: $ld_upload_dir";
            $fixes[] = "Fix permissions: chmod 755 $ld_upload_dir";
        }
    }
} else {
    echo "<p>WordPress not loaded - cannot check LearnDash status</p>";
}
echo "</div>";

// 6. Test file creation
echo "<div class='section'><h2>6. Write Test</h2>";
if ($wp_loaded && isset($upload_dir)) {
    $test_file = $upload_dir['path'] . '/test-upload-' . time() . '.txt';
    $test_content = 'This is a test file created by the diagnostic script at ' . date('Y-m-d H:i:s');

    if (file_put_contents($test_file, $test_content)) {
        echo "<p><span class='pass'>✓ Successfully created test file:</span> $test_file</p>";

        // Try to delete it
        if (unlink($test_file)) {
            echo "<p><span class='pass'>✓ Successfully deleted test file</span></p>";
        } else {
            echo "<p><span class='warn'>⚠ Could not delete test file (but creation worked)</span></p>";
        }
    } else {
        echo "<p><span class='fail'>✗ FAILED to create test file in upload directory</span></p>";
        $issues[] = "Cannot write files to upload directory: " . $upload_dir['path'];
        $fixes[] = "Check permissions and ownership of upload directory";
    }
}
echo "</div>";

// 7. Summary
echo "<div class='section'><h2>Summary</h2>";
if (empty($issues)) {
    echo "<p><span class='pass' style='font-size:18px;'>✓ No major issues detected!</span></p>";
    echo "<p>If you're still experiencing upload problems, check:</p>";
    echo "<ul>";
    echo "<li>Browser console for JavaScript errors</li>";
    echo "<li>WordPress admin → Media → Settings for upload path</li>";
    echo "<li>Plugin conflicts (disable all plugins except LearnDash and test)</li>";
    echo "<li>Theme conflicts (switch to Twenty Twenty-Three and test)</li>";
    echo "</ul>";
} else {
    echo "<p><span class='fail' style='font-size:18px;'>Found " . count($issues) . " issue(s):</span></p>";
    echo "<ol>";
    foreach ($issues as $issue) {
        echo "<li>$issue</li>";
    }
    echo "</ol>";

    echo "<h3>Recommended Fixes:</h3>";
    echo "<ol>";
    foreach ($fixes as $fix) {
        echo "<li>$fix</li>";
    }
    echo "</ol>";
}
echo "</div>";

echo "<div class='section' style='background:#fff3cd;border-left:4px solid #ffc107;'>";
echo "<h3>⚠ IMPORTANT SECURITY NOTE</h3>";
echo "<p><strong>DELETE THIS FILE (wp-upload-diagnostic.php) IMMEDIATELY AFTER USE!</strong></p>";
echo "<p>This diagnostic script exposes sensitive server information and should not be left accessible on your server.</p>";
echo "</div>";

echo "</body></html>";

// Helper function to convert PHP size notation to bytes
function return_bytes($size_str) {
    if (is_numeric($size_str)) {
        return $size_str;
    }
    $size_str = trim($size_str);
    $unit = strtolower($size_str[strlen($size_str)-1]);
    $size = (int)$size_str;

    switch($unit) {
        case 'g': $size *= 1024;
        case 'm': $size *= 1024;
        case 'k': $size *= 1024;
    }
    return $size;
}
