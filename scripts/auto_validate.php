<?php
// scripts/auto_validate.php
// Watches tmp/import_offset.txt and runs scripts/validate_import.php
// when the offset hasn't changed for --idle seconds AND no importer process is running.
// Usage: php scripts/auto_validate.php --idle=600 --check-interval=60

$opts = [];
foreach ($argv as $a) {
    if (strpos($a, '--idle=') === 0) $opts['idle'] = (int) substr($a, 7);
    if (strpos($a, '--check-interval=') === 0) $opts['check_interval'] = (int) substr($a, 17);
}
$idle = isset($opts['idle']) && $opts['idle']>0 ? $opts['idle'] : 600; // 10 minutes default
$checkInterval = isset($opts['check_interval']) && $opts['check_interval']>0 ? $opts['check_interval'] : 60;

chdir(__DIR__ . '/..');

$offsetFile = __DIR__ . '/../tmp/import_offset.txt';
$logFile = '/tmp/auto_validate.log';
$doneMarker = __DIR__ . '/../tmp/auto_validate_done.txt';

file_put_contents($logFile, date('c') . " - auto_validate started (idle={$idle}s, check_interval={$checkInterval}s)\n", FILE_APPEND);

$lastOffset = null;
$stableSeconds = 0;

while (true) {
    clearstatcache();
    $offset = file_exists($offsetFile) ? trim(@file_get_contents($offsetFile)) : null;
    // normalize
    if ($offset === '') $offset = null;

    if ($offset === $lastOffset && $offset !== null) {
        $stableSeconds += $checkInterval;
    } else {
        $stableSeconds = 0;
        $lastOffset = $offset;
    }

    $importerRunning = (bool) trim(shell_exec('pgrep -f "php scripts/import_api.php" || true'));

    file_put_contents($logFile, date('c') . " - offset=" . ($offset===null? 'N/A' : $offset) . " stableSeconds={$stableSeconds} importerRunning=" . ($importerRunning? '1':'0') . "\n", FILE_APPEND);

    if ($stableSeconds >= $idle && !$importerRunning) {
        // already ran
        if (file_exists($doneMarker)) {
            file_put_contents($logFile, date('c') . " - validation already run (marker exists). Exiting.\n", FILE_APPEND);
            exit(0);
        }
        file_put_contents($logFile, date('c') . " - idle threshold reached and importer not running; running validation...\n", FILE_APPEND);
        // run validation script synchronously and append output
        $cmd = 'php scripts/validate_import.php 2>&1';
        $out = shell_exec($cmd);
        file_put_contents($logFile, date('c') . " - validation output:\n" . $out . "\n", FILE_APPEND);
        file_put_contents($doneMarker, date('c') . " - ran validation\n");
        file_put_contents($logFile, date('c') . " - validation complete; exiting watcher.\n", FILE_APPEND);
        exit(0);
    }

    sleep($checkInterval);
}
