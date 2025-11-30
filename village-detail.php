<?php
require_once 'config.php';
$pageTitle = 'Village Details';
include 'header.php';

$conn = getDB();
$villageId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$vStmt = $conn->prepare("SELECT v.*, t.name as tehsil_name, d.name as district_name, s.name as state_name, t.id as tehsil_id, d.id as district_id, s.id as state_id
    FROM villages v
    LEFT JOIN tehsils t ON v.tehsil_id = t.id
    LEFT JOIN districts d ON COALESCE(v.district_id, t.district_id) = d.id
    LEFT JOIN states s ON d.state_id = s.id
    WHERE v.id = ?");
$vStmt->execute([$villageId]);
$vRow = $vStmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="container my-4">
    <div class="row">
        <div class="col-md-3">
            <?php include 'left-sidebar.php'; ?>
        </div>
        <div class="col-md-6">
            <?php if (!$vRow): ?>
                <div class="alert alert-warning">Village not found.</div>
            <?php else: ?>
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/">Home</a></li>
                        <li class="breadcrumb-item"><a href="/<?php echo slugify($vRow['state_name']); ?>"><?php echo htmlspecialchars($vRow['state_name']); ?></a></li>
                        <li class="breadcrumb-item"><a href="/<?php echo slugify($vRow['state_name']); ?>/<?php echo slugify($vRow['district_name']); ?>"><?php echo htmlspecialchars($vRow['district_name']); ?></a></li>
                        <?php if (!empty($vRow['tehsil_id'])): ?>
                            <li class="breadcrumb-item"><a href="/<?php echo slugify($vRow['state_name']); ?>/<?php echo slugify($vRow['district_name']); ?>/<?php echo slugify($vRow['tehsil_name']); ?>"><?php echo htmlspecialchars($vRow['tehsil_name']); ?></a></li>
                        <?php endif; ?>
                        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($vRow['name']); ?></li>
                    </ol>
                </nav>

                <h2 class="mb-3"><?php echo htmlspecialchars($vRow['name']); ?></h2>
                <p><strong>Population:</strong> <?php echo (int)$vRow['population']; ?></p>
                <p class="text-muted">This is a demo village record.</p>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <?php include 'right-sidebar.php'; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
