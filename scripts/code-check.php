<?php

/**
 * Automated Code Quality & Sanity Checker (E10 / E11 Audit Requirement)
 *
 * Runs:
 *  1. Syntax validation (`php -l`) on all PHP files in core directories.
 *  2. Detection of forgotten debug code (`dd()`, `dump()`, `var_dump()`).
 *  3. Detection of unresolved Git merge conflict markers (`<<<<<<<`, `=======`, `>>>>>>>`).
 *
 * Exits with status code 0 on success, 1 on failure.
 */

$scanDirectories = [
    __DIR__ . '/../app',
    __DIR__ . '/../config',
    __DIR__ . '/../database',
    __DIR__ . '/../routes',
];

$viewDirectory = __DIR__ . '/../resources/views';

$errors = [];
$totalFilesChecked = 0;
$syntaxErrors = 0;
$debugCodeFound = 0;
$conflictMarkersFound = 0;

echo "====================================================\n";
echo " Running Automated Code Quality Checks \n";
echo "====================================================\n\n";

// Helper to recursively get files
function getPhpFiles(string $dir, bool $includeBlade = false): array
{
    if (!is_dir($dir)) {
        return [];
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
    );

    $files = [];
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $ext = $file->getExtension();
            $path = $file->getPathname();

            if ($ext === 'php') {
                if (!$includeBlade && str_ends_with($path, '.blade.php')) {
                    continue;
                }
                $files[] = $path;
            }
        }
    }

    return $files;
}

// 1. Gather all PHP files for syntax check
$purePhpFiles = [];
foreach ($scanDirectories as $dir) {
    $purePhpFiles = array_merge($purePhpFiles, getPhpFiles($dir, false));
}

echo "1. Checking PHP Syntax (php -l)...\n";
$phpBinary = PHP_BINARY;

foreach ($purePhpFiles as $filePath) {
    $totalFilesChecked++;
    $output = [];
    $returnCode = 0;
    
    exec("\"{$phpBinary}\" -l \"{$filePath}\" 2>&1", $output, $returnCode);

    if ($returnCode !== 0) {
        $syntaxErrors++;
        $relPath = str_replace(dirname(__DIR__) . DIRECTORY_SEPARATOR, '', $filePath);
        $errors[] = "[SYNTAX ERROR] {$relPath}:\n  " . implode("\n  ", $output);
    }
}

echo "   -> Scanned {$totalFilesChecked} files. Syntax errors: {$syntaxErrors}\n\n";

// 2. Gather all files (including Blade views) for debug code & conflict marker check
$allCodeFiles = $purePhpFiles;
$allCodeFiles = array_merge($allCodeFiles, getPhpFiles($viewDirectory, true));

echo "2. Checking for Debug Code & Conflict Markers...\n";

$debugPattern = '/(?<![\/\*#\w])\b(dd|dump|var_dump)\s*\(/i';
$conflictPattern = '/^(<{7}|={7}|>{7})(\s+|$)/m';

foreach ($allCodeFiles as $filePath) {
    $relPath = str_replace(dirname(__DIR__) . DIRECTORY_SEPARATOR, '', $filePath);
    $lines = file($filePath, FILE_IGNORE_NEW_LINES);

    if ($lines === false) {
        continue;
    }

    $inBlockComment = false;

    foreach ($lines as $lineNum => $line) {
        $trimmed = trim($line);

        // Track multi-line comments
        if (str_contains($trimmed, '/*')) {
            $inBlockComment = true;
        }
        if ($inBlockComment) {
            if (str_contains($trimmed, '*/')) {
                $inBlockComment = false;
            }
            continue;
        }

        // Skip single-line comments
        if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '#') || str_starts_with($trimmed, '*')) {
            continue;
        }

        // Check for debug functions
        if (preg_match($debugPattern, $trimmed)) {
            // Confirm it's not preceded by a comment marker on the same line
            $beforeMatch = preg_split($debugPattern, $trimmed)[0] ?? '';
            if (!str_contains($beforeMatch, '//') && !str_contains($beforeMatch, '#')) {
                $debugCodeFound++;
                $errors[] = "[DEBUG CODE] {$relPath}:" . ($lineNum + 1) . " -> {$trimmed}";
            }
        }

        // Check for Git conflict markers
        if (preg_match($conflictPattern, $trimmed)) {
            $conflictMarkersFound++;
            $errors[] = "[CONFLICT MARKER] {$relPath}:" . ($lineNum + 1) . " -> {$trimmed}";
        }
    }
}

echo "   -> Debug statements found: {$debugCodeFound}\n";
echo "   -> Conflict markers found: {$conflictMarkersFound}\n\n";

// 3. Summary & Output
echo "====================================================\n";
if (empty($errors)) {
    echo " RESULT: ALL AUTOMATED CHECKS PASSED! [OK]\n";
    echo " - No syntax errors\n";
    echo " - No active debug statements (dd, dump, var_dump)\n";
    echo " - No unresolved git conflict markers\n";
    echo "====================================================\n";
    exit(0);
} else {
    echo " RESULT: CHECKS FAILED WITH " . count($errors) . " ISSUE(S)!\n";
    echo "====================================================\n\n";
    foreach ($errors as $error) {
        echo "{$error}\n\n";
    }
    exit(1);
}
