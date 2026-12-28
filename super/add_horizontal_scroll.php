<?php require_once __DIR__ . '/include/require_auth.php'; ?>
<?php
// Script to add horizontal scrolling to all tables in admin directory

// Function to add horizontal scrolling wrapper to tables in a file
function addHorizontalScrollToTables($filePath) {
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
        'add_horizontal_scroll.php' // Skip this file itself
    ];
    
    foreach ($skipFiles as $skipFile) {
        if (strpos($filePath, $skipFile) !== false) {
            return "Skipped: $filePath";
        }
    }
    
    // Read file content
    $content = file_get_contents($filePath);
    
    // Check if the file contains a table
    if (strpos($content, '<table') === false) {
        return "No tables found in: $filePath";
    }
    
    // Check if the file already has table-responsive divs
    if (strpos($content, 'table-responsive') !== false) {
        return "Already has table-responsive: $filePath";
    }
    
    // Check if the file already has overflow-x: auto
    if (strpos($content, 'overflow-x: auto') !== false) {
        return "Already has overflow-x: auto: $filePath";
    }
    
    // Add horizontal scrolling to tables
    // Pattern: find <div class="card-body"> followed by <table
    $pattern = '/(<div class="card-body">)\s*(<table)/';
    $replacement = '$1' . "\n" . '    <div style="overflow-x: auto; width: 100%;">' . "\n" . '    $2';
    $content = preg_replace($pattern, $replacement, $content);
    
    // Add closing div after </table>
    $pattern = '/(<\/table>)\s*(<\/div> <!-- end card body-->|<\/div>\s*<!-- end card body-->|<\/div>)/';
    $replacement = '$1' . "\n" . '    </div> <!-- end horizontal scroll wrapper -->' . "\n" . '    $2';
    $content = preg_replace($pattern, $replacement, $content);
    
    // Save the modified content
    if (file_put_contents($filePath, $content)) {
        return "Successfully added horizontal scrolling to: $filePath";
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
    $results[] = addHorizontalScrollToTables($file);
}

// Output results
echo "<h1>Table Horizontal Scrolling Update Results</h1>";
echo "<ul>";
foreach ($results as $result) {
    echo "<li>$result</li>";
}
echo "</ul>";
echo "<p>Total files processed: " . count($phpFiles) . "</p>";
?>
