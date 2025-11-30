<?php
require __DIR__ . '/../config.php';
try {
    $c = getDB();
    $tables = ['states','districts','tehsils','blocks','villages'];
    foreach ($tables as $t) {
        $count = (int) $c->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
        echo "{$t}: {$count}\n";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

?>