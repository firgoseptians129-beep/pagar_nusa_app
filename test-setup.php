<?php
// Test Setup Script for Pagar Nusa App
echo "<h1>Pagar Nusa App - Test Setup</h1>";
echo "<style>body { font-family: Arial, sans-serif; margin: 20px; } .success { color: green; } .error { color: red; } .warning { color: orange; }</style>";

// Test PHP Version
echo "<h2>1. PHP Version Check</h2>";
if (version_compare(PHP_VERSION, '7.4.0', '>=')) {
    echo "<p class='success'>✓ PHP Version: " . PHP_VERSION . " - OK</p>";
} else {
    echo "<p class='error'>✗ PHP Version: " . PHP_VERSION . " - Minimum required: 7.4.0</p>";
}

// Test Required Extensions
echo "<h2>2. Required PHP Extensions</h2>";
$required_extensions = ['mysqli', 'session', 'fileinfo', 'gd'];
$missing_extensions = [];

foreach ($required_extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "<p class='success'>✓ $ext extension loaded</p>";
    } else {
        echo "<p class='error'>✗ $ext extension missing</p>";
        $missing_extensions[] = $ext;
    }
}

// Test Database Connection
echo "<h2>3. Database Connection Test</h2>";
require_once 'includes/db.php';

if ($conn) {
    echo "<p class='success'>✓ Database connection successful</p>";

    // Test if tables exist
    echo "<h3>Checking Database Tables:</h3>";
    $tables = ['users', 'anggota', 'settings'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows > 0) {
            echo "<p class='success'>✓ Table '$table' exists</p>";
        } else {
            echo "<p class='error'>✗ Table '$table' missing</p>";
        }
    }

    // Test sample data
    echo "<h3>Checking Sample Data:</h3>";
    $user_count = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
    $anggota_count = $conn->query("SELECT COUNT(*) as count FROM anggota")->fetch_assoc()['count'];

    echo "<p class='success'>✓ Users table has $user_count records</p>";
    echo "<p class='success'>✓ Anggota table has $anggota_count records</p>";

    $conn->close();
} else {
    echo "<p class='error'>✗ Database connection failed</p>";
    echo "<p class='error'>Error: " . mysqli_connect_error() . "</p>";
}

// Test File Permissions
echo "<h2>4. File Permissions Test</h2>";
$test_file = 'uploads/test_write.txt';
if (is_writable('uploads/')) {
    // Try to write a test file
    if (file_put_contents($test_file, 'test')) {
        echo "<p class='success'>✓ Uploads folder is writable</p>";
        unlink($test_file); // Clean up
    } else {
        echo "<p class='error'>✗ Cannot write to uploads folder</p>";
    }
} else {
    echo "<p class='error'>✗ Uploads folder is not writable</p>";
}

// Test GD Library for image processing
echo "<h2>5. Image Processing Test</h2>";
if (function_exists('imagecreatetruecolor')) {
    echo "<p class='success'>✓ GD Library available for image processing</p>";
} else {
    echo "<p class='warning'>⚠ GD Library not available - image upload may not work properly</p>";
}

// Summary
echo "<h2>6. Setup Summary</h2>";
$issues = [];

if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    $issues[] = "PHP version too old";
}

if (!empty($missing_extensions)) {
    $issues[] = "Missing PHP extensions: " . implode(', ', $missing_extensions);
}

if (!$conn) {
    $issues[] = "Database connection failed";
}

if (!is_writable('uploads/')) {
    $issues[] = "Uploads folder not writable";
}

if (empty($issues)) {
    echo "<p class='success'>🎉 Setup appears to be correct! You can now use the application.</p>";
    echo "<p><a href='login.php'>Go to Login Page</a></p>";
} else {
    echo "<p class='error'>❌ Setup has issues that need to be fixed:</p>";
    echo "<ul>";
    foreach ($issues as $issue) {
        echo "<li>$issue</li>";
    }
    echo "</ul>";
    echo "<p>Please check the SETUP-WINDOWS.md file for detailed instructions.</p>";
}

echo "<hr>";
echo "<p><small>Test completed at: " . date('Y-m-d H:i:s') . "</small></p>";
?>
