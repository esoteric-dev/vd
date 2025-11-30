<?php
require_once 'config.php';
$pageTitle = 'Block Details';
include 'header.php';

$conn = getDB();
$blockId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$block = $conn->prepare("SELECT b.id, b.name, d.id as district_id, d.name as district_name, s.id as state_id, s.name as state_name
    FROM blocks b
    INNER JOIN districts d ON b.district_id = d.id
    INNER JOIN states s ON d.state_id = s.id
    WHERE b.id = ?");
$block->execute([$blockId]);
$blockRow = $block->fetch(PDO::FETCH_ASSOC);

?>

<div class="container my-4">
    <div class="row">
        <div class="col-md-3">
            <?php include 'left-sidebar.php'; ?>
        </div>
        <div class="col-md-6">
            <?php if (!$blockRow): ?>
                <div class="alert alert-warning">Block not found.</div>
            <?php else: ?>
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/">Home</a></li>
                        <li class="breadcrumb-item"><a href="/">States</a></li>
                        <li class="breadcrumb-item"><a href="/<?php echo slugify($blockRow['state_name']); ?>"><?php echo htmlspecialchars($blockRow['state_name']); ?></a></li>
                        <li class="breadcrumb-item"><a href="/<?php echo slugify($blockRow['state_name']) . '/' . slugify($blockRow['district_name']); ?>"><?php echo htmlspecialchars($blockRow['district_name']); ?></a></li>
                        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($blockRow['name']); ?> - Villages</li>
                    </ol>
                </nav>

                <h2 class="mb-4 fw-bold"><?php echo htmlspecialchars($blockRow['name']); ?></h2>

                <?php
                $hasVillages = (bool) $conn->query("SHOW TABLES LIKE 'villages'")->fetchColumn();
                if ($hasVillages) {
                    $vStmt = $conn->prepare("SELECT id, name, population FROM villages WHERE block_id = ? ORDER BY name");
                    $vStmt->execute([$blockId]);
                } else {
                    $vStmt = null;
                }

                if ($vStmt === null) {
                    echo '<div class="alert alert-info">Village-level records are not available in this database. I can seed demo villages if you want.</div>';
                } else {
                    echo '<div class="list-group">';
                    $count = 0;
                    while ($v = $vStmt->fetch(PDO::FETCH_ASSOC)) {
                        $count++;
                        echo '<a class="list-group-item list-group-item-action" href="#">' . htmlspecialchars($v['name']);
                        if (isset($v['population'])) echo ' <small class="text-muted">(' . (int)$v['population'] . ')</small>';
                        echo '</a>';
                    }
                    if ($count === 0) {
                        echo '<div class="alert alert-secondary">No villages found for this block.</div>';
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
