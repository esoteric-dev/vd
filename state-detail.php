<?php
require_once 'config.php';
$pageTitle = 'State Details';
include 'header.php';

$conn = getDB();
$stateId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$state = $conn->prepare("SELECT id, name FROM states WHERE id = ?");
$state->execute([$stateId]);
$stateRow = $state->fetch(PDO::FETCH_ASSOC);
?>

<div class="container my-4">
    <div class="row">
        <div class="col-md-3">
            <?php include 'left-sidebar.php'; ?>
        </div>

        <div class="col-md-6">
            <?php if (!$stateRow): ?>
                <div class="alert alert-warning">State not found.</div>
            <?php else: ?>
                <!-- Back button removed as requested -->

                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/">Home</a></li>
                        <li class="breadcrumb-item"><a href="/">States</a></li>
                        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($stateRow['name']); ?> - Districts</li>
                    </ol>
                </nav>
                <h1 class="mb-4 fw-bold">District List of <?php echo htmlspecialchars($stateRow['name']); ?></h1>
                

                <div class="row states-grid">
                    <?php
                    // Fetch districts for this state and their aggregated counts
                    $stmt = $conn->prepare(
                        "SELECT d.id, d.name,
                            (SELECT COUNT(*) FROM tehsils t WHERE t.district_id = d.id) AS tehsil_count,
                            (SELECT COUNT(*) FROM blocks b WHERE b.district_id = d.id) AS block_count,
                            (SELECT COUNT(*) FROM villages v JOIN tehsils t2 ON v.tehsil_id = t2.id WHERE t2.district_id = d.id) AS village_count
                        FROM districts d WHERE d.state_id = ? ORDER BY d.name"
                    );
                    $stmt->execute([$stateId]);

                    $i = 1;
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    ?>
                    <div class="col-12 mb-3">
                        <a href="/<?php echo slugify($stateRow['name']); ?>/<?php echo slugify($row['name']); ?>" class="text-reset text-decoration-none d-block" aria-label="Open details for <?php echo htmlspecialchars($row['name']); ?>">
                            <div class="card state-card h-100 shadow-sm hover-shadow">
                                <div class="card-body">
                                    <div class="state-meta-grid">
                                        <div>
                                            <span class="state-number-badge"><?php echo $i; ?></span>
                                        </div>
                                        <div class="meta-content">
                                            <div class="d-flex align-items-center gap-2 mb-1">
                                                <i class="fas fa-city text-primary"></i>
                                                <h5 class="card-title mb-0"><?php echo htmlspecialchars($row['name']); ?></h5>
                                            </div>
                                            <p class="card-text small mb-0">
                                                <span class="me-3"><strong><?php echo $row['tehsil_count']; ?></strong> Sub-Districts</span>
                                                <span class="me-3"><strong><?php echo $row['block_count']; ?></strong> Blocks</span>
                                                <span><strong><?php echo $row['village_count']; ?></strong> Villages</span>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php $i++; } ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-md-3">
            <?php include 'right-sidebar.php'; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
