<?php
// Us folder ka naam jahan aapko text find karna hai
$directory = 'status'; 

// Woh exact text jo aap dhoondna chahte hain
$search_text = "'status' => '";

// Check karte hain ke folder majood hai ya nahi
if (!is_dir($directory)) {
    die("Error: '<strong>$directory</strong>' naam ka folder nahi mila. Barae meharbani folder ka naam theek karein.");
}

echo "<h3>Searching for: <code>" . htmlspecialchars($search_text) . "</code> in folder: <code>$directory</code></h3>";
echo "<ul>";

// Folder aur uske sub-folders mein files dhoondne ke liye Iterators ka use
$iterator = new RecursiveDirectoryIterator($directory);
$files = new RecursiveIteratorIterator($iterator);
$found_count = 0;

foreach ($files as $file) {
    // Sirf files ko read karein, folders ko ignore karein (. aur ..)
    if ($file->isFile()) {
        $filepath = $file->getPathname();
        
        // File ka data read karein
        $contents = file_get_contents($filepath);
        
        // Agar file mein text mil jaye
        if (strpos($contents, $search_text) !== false) {
            echo "<li>Text found in: <strong>" . $filepath . "</strong></li>";
            $found_count++;
        }
    }
}

echo "</ul>";

// Result summary
if ($found_count == 0) {
    echo "<p style='color: red;'>Yeh text kisi bhi file mein nahi mila.</p>";
} else {
    echo "<p style='color: green;'><strong>Search Complete! Total files found: $found_count</strong></p>";
}
?>