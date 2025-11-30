<?php
require_once 'config.php';
$pageTitle = 'Tehsil Details';
include 'header.php';

$conn = getDB();
$tehsilId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$tehsil = $conn->prepare("SELECT t.id, t.name, d.id as district_id, d.name as district_name, s.id as state_id, s.name as state_name
    FROM tehsils t
    INNER JOIN districts d ON t.district_id = d.id
    INNER JOIN states s ON d.state_id = s.id
    WHERE t.id = ?");
$tehsil->execute([$tehsilId]);
$tehsilRow = $tehsil->fetch(PDO::FETCH_ASSOC);

?>

<div class="container my-4">
    <div class="row">
        <div class="col-md-3">
            <?php include 'left-sidebar.php'; ?>
        </div>
        <div class="col-md-6">
            <?php if (!$tehsilRow): ?>
                <div class="alert alert-warning">Tehsil not found.</div>
            <?php else: ?>
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/">Home</a></li>
                        <li class="breadcrumb-item"><a href="/">States</a></li>
                        <li class="breadcrumb-item"><a href="/<?php echo slugify($tehsilRow['state_name']); ?>"><?php echo htmlspecialchars($tehsilRow['state_name']); ?></a></li>
                        <li class="breadcrumb-item"><a href="/<?php echo slugify($tehsilRow['state_name']); ?>/<?php echo slugify($tehsilRow['district_name']); ?>"><?php echo htmlspecialchars($tehsilRow['district_name']); ?></a></li>
                        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($tehsilRow['name']); ?> - Villages</li>
                    </ol>
                </nav>
                <h1 class="mb-4 fw-bold">Village List of <?php echo htmlspecialchars($tehsilRow['name']); ?></h1>
                <?php
                // If a villages table exists with tehsil_id, list villages. Otherwise show helpful message.
                $hasVillages = (bool) $conn->query("SHOW TABLES LIKE 'villages'")->fetchColumn();

                if ($hasVillages) {
                    // Prefer village.tehsil_id if present, else try village.block_id -> blocks -> tehsil mapping
                    $vColStmt = $conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'villages' AND COLUMN_NAME = 'tehsil_id'");
                    $vColStmt->execute();
                    $villagesHaveTehsil = (bool) $vColStmt->fetchColumn();

                    if ($villagesHaveTehsil) {
                        $vStmt = $conn->prepare("SELECT id, name, population FROM villages WHERE tehsil_id = ? ORDER BY name");
                        $vStmt->execute([$tehsilId]);
                    } else {
                        // Try villages linked to blocks: join blocks -> villages where blocks.tehsil_id = ? (if blocks.tehsil_id exists)
                        $blocksTehsilStmt = $conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'blocks' AND COLUMN_NAME = 'tehsil_id'");
                        $blocksTehsilStmt->execute();
                        $blocksHaveTehsil = (bool) $blocksTehsilStmt->fetchColumn();

                        if ($blocksHaveTehsil) {
                            $vStmt = $conn->prepare("SELECT v.id, v.name, v.population FROM villages v JOIN blocks b ON v.block_id = b.id WHERE b.tehsil_id = ? ORDER BY v.name");
                            $vStmt->execute([$tehsilId]);
                        } else {
                            $vStmt = null;
                        }
                    }
                } else {
                    $vStmt = null;
                }

                if ($vStmt === null) {
                    echo '<div class="alert alert-info">Village-level records are not available in this database. If you want, I can add a small demo <code>villages</code> table and seed sample villages for this tehsil so you can browse them.</div>';
                } else {
                    echo '<div class="list-group">';
                    $count = 0;
                    while ($v = $vStmt->fetch(PDO::FETCH_ASSOC)) {
                        $count++;
                        $vHref = '/' . slugify($tehsilRow['state_name']) . '/' . slugify($tehsilRow['district_name']) . '/' . slugify($tehsilRow['name']) . '/' . slugify($v['name']);
                        // Number each village for easy reference
                        echo '<a class="list-group-item list-group-item-action d-flex align-items-start" href="' . $vHref . '">';
                        echo '<span class="me-3 text-muted fw-semibold">' . $count . '.</span>';
                        echo '<div class="flex-grow-1">' . htmlspecialchars($v['name']);
                        // Show population only when it's a positive number (hide 0 or empty)
                        if (isset($v['population']) && (int)$v['population'] > 0) {
                            echo ' <small class="text-muted">(' . (int)$v['population'] . ')</small>';
                        }
                        echo '</div>';
                        echo '</a>';
                    }
                    if ($count === 0) {
                        echo '<div class="alert alert-secondary">No villages found for this tehsil.</div>';
                    }
                    echo '</div>';
                }
                ?>
            <?php endif; ?>
        </div>

        <div class="col-md-3">
            <?php include 'right-sidebar.php'; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

