<?php require_once __DIR__ . '/include/require_auth.php'; ?>
<?php
// Script to revert horizontal scrolling changes from tables in admin directory

// Function to remove horizontal scrolling wrapper from tables in a file
function removeHorizontalScrollFromTables($filePath) {
    if (!file_exists($filePath)) {
        return "File not found: $filePath";
    }
    
    // Skip files that don't need modification
    $skipFiles = [
        'header.php', 
        'footer.php', 
        'sidebar.php',
        'auth-login.php',
        'auth-logout.php',
        'include/config.php',
        'include/action.php',
        'add_horizontal_scroll.php',
        'revert_horizontal_scroll.php' // Skip this file itself
    ];
    
    foreach ($skipFiles as $skipFile) {
        if (strpos($filePath, $skipFile) !== false) {
            return "Skipped: $filePath";
        }
    }
    
    // Read file content
    $content = file_get_contents($filePath);
    
    // Check if the file contains the wrapper we added
    if (strpos($content, '<div style="overflow-x: auto; width: 100%;">') === false && 
        strpos($content, '<!-- end horizontal scroll wrapper -->') === false) {
        return "No horizontal scroll wrapper found in: $filePath";
    }
    
    // Remove the opening wrapper div
    $content = str_replace('<div style="overflow-x: auto; width: 100%;">', '', $content);
    
    // Remove the closing wrapper div and comment
    $content = str_replace('</div> <!-- end horizontal scroll wrapper -->', '', $content);
    
    // Save the modified content
    if (file_put_contents($filePath, $content)) {
        return "Successfully removed horizontal scrolling from: $filePath";
    } else {
        return "Failed to write to: $filePath";
    }
}

// Get all PHP files in the admin directory
function getAllPhpFiles($dir) {
    $phpFiles = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $phpFiles[] = $file->getPathname();
        }
    }
    
    return $phpFiles;
}

// Main execution
$adminDir = __DIR__; // Current directory (admin)
$phpFiles = getAllPhpFiles($adminDir);
$results = [];

foreach ($phpFiles as $file) {
    $results[] = removeHorizontalScrollFromTables($file);
}

// Output results
echo "<h1>Revert Table Horizontal Scrolling Results</h1>";
echo "<ul>";
foreach ($results as $result) {
    echo "<li>$result</li>";
}
echo "</ul>";
echo "<p>Total files processed: " . count($phpFiles) . "</p>";
?>
