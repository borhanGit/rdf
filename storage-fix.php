<?php

/**
 * ONE-TIME FIX: Create full storage structure, symlink, and permissions.
 * Upload to public_html/public/, visit once, then DELETE immediately.
 */
echo '<h2>Storage Fix v2</h2>';

$base = dirname(__DIR__); // public_html/

// 1. Create missing directories
$dirs = [
    $base.'/storage',
    $base.'/storage/app',
    $base.'/storage/app/public',
    $base.'/storage/app/public/settings',
    $base.'/storage/app/public/settings/logo',
    $base.'/storage/app/public/settings/favicon',
    $base.'/storage/app/public/settings/slides',
];

foreach ($dirs as $dir) {
    if (! is_dir($dir)) {
        mkdir($dir, 0755, true);
        echo '<p>✅ Created: '.str_replace($base.'/', '', $dir).'</p>';
    } else {
        echo '<p>⚠️ Exists: '.str_replace($base.'/', '', $dir).'</p>';
    }
}

// 2. Fix permissions on all directories
function fixPerms($dir)
{
    if (is_dir($dir)) {
        chmod($dir, 0775);

        return true;
    }

    return false;
}

$allDirs = [
    $base.'/storage',
    $base.'/storage/app',
    $base.'/storage/app/public',
    $base.'/storage/framework',
    $base.'/storage/framework/cache',
    $base.'/storage/framework/sessions',
    $base.'/storage/framework/views',
    $base.'/storage/logs',
];

foreach ($allDirs as $dir) {
    fixPerms($dir);
}
echo '<p>✅ Fixed directory permissions (775)</p>';

// 3. Remove real public/storage if it exists (not a symlink)
$publicStorage = $base.'/public/storage';
if (is_dir($publicStorage) && ! is_link($publicStorage)) {
    // Check if it has any real files
    $files = scandir($publicStorage);
    $realFiles = array_diff($files, ['.', '..']);
    if (empty($realFiles)) {
        // Empty folder, safe to remove
        rmdir($publicStorage);
        echo '<p>✅ Removed empty public/storage folder</p>';
    } else {
        rename($publicStorage, $base.'/storage/public_backup');
        echo '<p>⚠️ Moved public/storage to storage/public_backup (had files in it)</p>';
    }
}

// 4. Create symlink: public/storage -> ../storage/app/public
$target = $base.'/storage/app/public';
if (! file_exists($publicStorage)) {
    symlink($target, $publicStorage);
    echo '<p>✅ Created symlink: public/storage → storage/app/public</p>';
} elseif (is_link($publicStorage)) {
    echo '<p>✅ Symlink already exists</p>';
} else {
    echo '<p>❌ Could not create symlink — public/storage still exists as a folder. Delete it manually via File Manager.</p>';
}

// 5. Write test
$testFile = $target.'/.write_test';
if (file_put_contents($testFile, 'ok') !== false) {
    unlink($testFile);
    echo '<p>✅ Write test PASSED — Apache can write to storage/app/public/</p>';
} else {
    echo '<p>❌ Write test FAILED. Check that the folder owner matches your cPanel user.</p>';
}

// 6. Symlink test
if (is_link($publicStorage) && is_dir($publicStorage)) {
    echo '<p>✅ Symlink works — public/storage/ is accessible</p>';
} else {
    echo '<p>❌ Symlink broken or missing</p>';
}

echo '<hr><p><strong>Done! DELETE this file now. Then upload your logo again via admin.</strong></p>';
