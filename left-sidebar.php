<?php
// Ensure config (and getDB) is available when this file is included directly
if (!function_exists('getDB')) {
    $cfg = __DIR__ . '/config.php';
    if (file_exists($cfg)) {
        require_once $cfg;
    }
}
?>
<div class="left-sidebar bg-light p-3 rounded shadow-sm">
<!-- Statistics -->
    <div class="card bg-primary text-white">
        <div class="card-body">
            <h6 class="card-title"><i class="fas fa-chart-bar"></i> Statistics</h6>
            <?php
            $conn = getDB();
            $totalStates = (int) $conn->query("SELECT COUNT(*) FROM states")->fetchColumn();
            $totalDistricts = (int) $conn->query("SELECT COUNT(*) FROM districts")->fetchColumn();
            $totalBlocks = (int) $conn->query("SELECT COUNT(*) FROM blocks")->fetchColumn();

            // Sub-districts (tehsils) — prefer actual table, otherwise fall back to districts.tehsil_count
            $hasTehsils = (bool) $conn->query("SHOW TABLES LIKE 'tehsils'")->fetchColumn();
            if ($hasTehsils) {
                $totalSubdistricts = (int) $conn->query("SELECT COUNT(*) FROM tehsils")->fetchColumn();
            } else {
                $totalSubdistricts = (int) $conn->query("SELECT COALESCE(SUM(tehsil_count),0) FROM districts")->fetchColumn();
            }

            // Villages — prefer explicit villages table, otherwise sum village_count from blocks or tehsils if present
            $hasVillages = (bool) $conn->query("SHOW TABLES LIKE 'villages'")->fetchColumn();
            if ($hasVillages) {
                $totalVillages = (int) $conn->query("SELECT COUNT(*) FROM villages")->fetchColumn();
            } else {
                // check blocks.village_count
                $colStmt = $conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'blocks' AND COLUMN_NAME = 'village_count'");
                $colStmt->execute();
                if ($colStmt->fetchColumn()) {
                    $totalVillages = (int) $conn->query("SELECT COALESCE(SUM(village_count),0) FROM blocks")->fetchColumn();
                } else {
                    // check tehsils.village_count
                    $colStmt2 = $conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tehsils' AND COLUMN_NAME = 'village_count'");
                    $colStmt2->execute();
                    if ($colStmt2->fetchColumn()) {
                        $totalVillages = (int) $conn->query("SELECT COALESCE(SUM(village_count),0) FROM tehsils")->fetchColumn();
                    } else {
                        $totalVillages = 0;
                    }
                }
            }
            ?>
            <ul class="list-unstyled mb-0">
                <li><i class="fas fa-check-circle"></i> <a href="/" class="text-white text-decoration-none">States: <?php echo $totalStates; ?></a></li>
                <li><i class="fas fa-check-circle"></i> <a href="/all-districts" class="text-white text-decoration-none">Districts: <?php echo $totalDistricts; ?></a></li>
                <li><i class="fas fa-check-circle"></i> <a href="/all-tehsils" class="text-white text-decoration-none">Sub-districts: <?php echo $totalSubdistricts; ?></a></li>
                <li><i class="fas fa-check-circle"></i> <a href="/all-blocks" class="text-white text-decoration-none">Blocks: <?php echo $totalBlocks; ?></a></li>
                <li><i class="fas fa-check-circle"></i> <a href="/all-villages" class="text-white text-decoration-none">Villages: <?php echo $totalVillages; ?></a></li>
            </ul>
        </div>
    </div>

    
     <!-- Popular Tehsils -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-0"><i class="fas fa-fire"></i> Popular Tehsils</h6>
            </div>
            <div class="list-group list-group-flush">
                <?php
                $conn = getDB();
                $tehsilsStmt = $conn->query("SELECT d.id, d.name, s.name as state_name FROM districts d INNER JOIN states s ON d.state_id = s.id ORDER BY RAND() LIMIT 5");
                $tehsils = $tehsilsStmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($tehsils as $row) {
                    echo '<a href="/' . slugify($row['state_name']) . '/' . slugify($row['name']) . '" class="list-group-item list-group-item-action">';
                    echo '<i class="fas fa-map-pin text-primary"></i> ' . htmlspecialchars($row['name']) . ', ' . htmlspecialchars($row['state_name']);
                    echo '</a>';
                }
                ?>
            </div>
        </div>

    <!-- Popular Blocks -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-0"><i class="fas fa-fire"></i> Popular Blocks</h6>
            </div>
            <div class="list-group list-group-flush">
                <?php
                $conn = getDB();
                $blocksStmt = $conn->query("SELECT d.id, d.name, s.name as state_name FROM districts d INNER JOIN states s ON d.state_id = s.id ORDER BY RAND() LIMIT 5");
                $blocks = $blocksStmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($blocks as $row) {
                    echo '<a href="/' . slugify($row['state_name']) . '/' . slugify($row['name']) . '" class="list-group-item list-group-item-action">';
                    echo '<i class="fas fa-map-pin text-primary"></i> ' . htmlspecialchars($row['name']) . ', ' . htmlspecialchars($row['state_name']);
                    echo '</a>';
                }
                ?>
            </div>
        </div>

    
    <!-- Left Sidebar Advertisement (300x250) -->
    <div class="card mb-4 left-ad-card">
        <div class="card-body text-center">
            <!-- Replace the below placeholder with your Google AdSense code. Example:
                 <ins class="adsbygoogle"
                      style="display:inline-block;width:300px;height:250px"
                      data-ad-client="ca-pub-XXXXXXXXXXXX"
                      data-ad-slot="YYYYYYYYYY"></ins>
                 <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
            -->
            <div class="ad-placeholder bg-secondary text-white p-3 rounded" style="min-height:250px; display:flex; align-items:center; justify-content:center;">
                <strong>300 x 250</strong>
            </div>
        </div>
    </div>
</div>
