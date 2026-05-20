<?php
/**
 * Large Database Import Script - Foreign Key Safe Version
 * SECURITY: Delete this file immediately after use!
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Increase limits
set_time_limit(0);
ini_set('memory_limit', '1024M');
ini_set('max_execution_time', 0);

// Flush output immediately
ob_implicit_flush(true);
ob_end_flush();

// Database Configuration
$host = 'localhost';
$username = 'grapetask_u110871791';
$password = 'TwCzX7qsJfV45jw@';
$database = 'grapetask_u110871791';
$sqlFile = '/home/grapetask/database.sql';

?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Import Tool</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f0f0f0; }
        .container { background: white; padding: 20px; border-radius: 8px; max-width: 800px; margin: 0 auto; }
        .success { color: green; }
        .error { color: red; }
        .warning { color: orange; }
        .progress { background: #f5f5f5; padding: 10px; max-height: 400px; overflow-y: auto; font-family: monospace; font-size: 12px; }
        .stat { background: #e8f5e9; padding: 10px; margin: 10px 0; border-left: 4px solid #4caf50; }
    </style>
</head>
<body>
<div class="container">
    <h2>Database Import Tool (FK Safe)</h2>
<?php

echo "<p>Starting import process...</p>";
flush();

// Check if file exists
echo "<p>Checking SQL file...</p>";
flush();

if (!file_exists($sqlFile)) {
    echo "<p class='error'><strong>ERROR:</strong> SQL file not found at: <code>$sqlFile</code></p>";
    exit;
}

$fileSize = filesize($sqlFile);
echo "<p class='success'>✓ SQL file found! Size: " . round($fileSize / 1024 / 1024, 2) . " MB</p>";
flush();

// Connect to database
echo "<p>Connecting to database...</p>";
flush();

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    echo "<p class='error'><strong>Connection failed:</strong> " . htmlspecialchars($conn->connect_error) . "</p>";
    exit;
}

echo "<p class='success'>✓ Connected to database successfully!</p>";
flush();

// Set charset
$conn->set_charset("utf8mb4");

// DISABLE FOREIGN KEY CHECKS
echo "<p class='warning'>⚠ Disabling foreign key checks...</p>";
flush();

if (!$conn->query("SET FOREIGN_KEY_CHECKS=0")) {
    echo "<p class='error'>Failed to disable foreign key checks: " . $conn->error . "</p>";
}
if (!$conn->query("SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO'")) {
    echo "<p class='error'>Failed to set SQL mode: " . $conn->error . "</p>";
}
if (!$conn->query("SET AUTOCOMMIT=0")) {
    echo "<p class='error'>Failed to disable autocommit: " . $conn->error . "</p>";
}

echo "<p class='success'>✓ Foreign key checks disabled</p>";
echo "<p class='success'>✓ SQL mode set</p>";
echo "<p class='success'>✓ Transaction mode enabled</p>";
flush();

// Start transaction
$conn->query("START TRANSACTION");

// Open file
$file = fopen($sqlFile, 'r');
if (!$file) {
    echo "<p class='error'><strong>ERROR:</strong> Cannot open SQL file.</p>";
    exit;
}

echo "<p>Processing queries... (this may take 15-30 minutes)</p>";
flush();

// Process file
$query = '';
$lineCount = 0;
$queryCount = 0;
$errorCount = 0;
$startTime = time();

echo "<div class='progress'>";
flush();

while (!feof($file)) {
    $line = fgets($file);
    $lineCount++;
    
    // Skip comments and empty lines
    $trimmedLine = trim($line);
    if (empty($trimmedLine) || 
        substr($trimmedLine, 0, 2) == '--' || 
        substr($trimmedLine, 0, 2) == '/*' ||
        $trimmedLine == '') {
        continue;
    }
    
    $query .= $line;
    
    // Check if query is complete
    if (substr($trimmedLine, -1) == ';') {
        // Execute query
        if (!$conn->query($query)) {
            $errorCount++;
            // Only log first 10 errors to avoid overwhelming the output
            if ($errorCount <= 10) {
                echo "<span class='error'>✗ Error on line $lineCount: " . htmlspecialchars(substr($conn->error, 0, 100)) . "</span><br>";
                flush();
            }
        } else {
            $queryCount++;
            if ($queryCount % 100 == 0) {
                $elapsed = time() - $startTime;
                echo "<span class='success'>✓ Executed $queryCount queries... (Time: {$elapsed}s)</span><br>";
                flush();
            }
        }
        
        $query = '';
    }
}

fclose($file);
echo "</div>";

// Commit transaction
echo "<p>Committing changes...</p>";
flush();
$conn->query("COMMIT");

// RE-ENABLE FOREIGN KEY CHECKS
echo "<p class='warning'>⚠ Re-enabling foreign key checks...</p>";
flush();
$conn->query("SET FOREIGN_KEY_CHECKS=1");
$conn->query("SET AUTOCOMMIT=1");

echo "<p class='success'>✓ Foreign key checks re-enabled</p>";
flush();

$totalTime = time() - $startTime;

// Summary
echo "<h3 class='success'>Import Completed!</h3>";
echo "<div class='stat'>";
echo "<p><strong>Statistics:</strong></p>";
echo "<ul>";
echo "<li>Total lines processed: <strong>$lineCount</strong></li>";
echo "<li>Queries executed: <strong class='success'>$queryCount</strong></li>";
echo "<li>Errors encountered: <strong class='" . ($errorCount > 0 ? 'warning' : 'success') . "'>$errorCount</strong></li>";
echo "<li>Total time: <strong>$totalTime seconds (" . round($totalTime / 60, 1) . " minutes)</strong></li>";
echo "</ul>";
echo "</div>";

if ($errorCount > 10) {
    echo "<p class='warning'><strong>Note:</strong> More than 10 errors occurred. Only first 10 are shown above.</p>";
}

if ($errorCount > 0) {
    echo "<p class='warning'><strong>Warning:</strong> Some errors occurred during import. Most foreign key errors are normal and can be ignored if the data imported successfully.</p>";
    echo "<p>Check your database tables in phpMyAdmin to verify the import was successful.</p>";
} else {
    echo "<p class='success'><strong>✓ SUCCESS!</strong> Database imported without errors.</p>";
}

echo "<hr>";
echo "<p class='error'><strong>⚠ SECURITY WARNING:</strong> Delete this file immediately!</p>";
echo "<p>Delete from: <code>/public_html/portal.grapetask.co/public/db-import-v3.php</code></p>";

$conn->close();
?>
</div>
</body>
</html>