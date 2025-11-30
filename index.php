<?php
require_once 'config.php';
$pageTitle = 'Home';
include 'header.php';
?>

<div class="container my-4">
    <div class="row">
        <!-- Left Sidebar -->
        <div class="col-md-3">
            <?php include 'left-sidebar.php'; ?>
        </div>

        <!-- Main Content -->
        <div class="col-md-6">

            <!-- Welcome Section -->
            <div class="card mb-4">
                <div class="card-body">
                    <h3 class="card-title text-primary">Welcome to Indian Village Directory</h3>
                    <p class="card-text">Indian Village Directory offers accurate and updated details about Indian States, Districts, Tehsils, Blocks, and Villages. Explore our easy-to-use database to find complete administrative information and village-level insights across the country.</p>
                </div>
            </div>

            <!-- States Grid -->
            <h2 class="mb-4 fw-bold">Select a State</h2>
            <p>Use the List of States option below to browse any state and instantly access its districts, blocks, and villages in a structured format for quick navigation and reliable data discovery.</p>
            <div class="row states-grid">
                <?php
                $conn = getDB();
                $stmt = $conn->query(
                    "SELECT s.id, s.name,
                        (SELECT COUNT(*) FROM districts d WHERE d.state_id = s.id) AS district_count,
                        (SELECT COUNT(*) FROM tehsils t JOIN districts d ON t.district_id = d.id WHERE d.state_id = s.id) AS tehsil_count,
                        (SELECT COUNT(*) FROM blocks b JOIN districts d ON b.district_id = d.id WHERE d.state_id = s.id) AS block_count,
                        (SELECT COUNT(*) FROM villages v JOIN tehsils t ON v.tehsil_id = t.id JOIN districts d ON t.district_id = d.id WHERE d.state_id = s.id) AS village_count
                    FROM states s ORDER BY s.name"
                );
                // 1-based counter for numbering states in the main list
                $i = 1;
                while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                ?>
                <div class="col-12 mb-3">
                    <a href="/<?php echo slugify($row['name']); ?>" class="text-reset text-decoration-none d-block" aria-label="Open details for <?php echo htmlspecialchars($row['name']); ?>">
                        <div class="card state-card h-100 shadow-sm hover-shadow">
                            <div class="card-body">
                                <div class="state-meta-grid">
                                    <div>
                                        <span class="state-number-badge"><?php echo $i; ?></span>
                                    </div>
                                    <div class="meta-content">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <i class="fas fa-map-marked-alt text-primary"></i>
                                            <h5 class="card-title mb-0"><?php echo htmlspecialchars($row['name']); ?></h5>
                                        </div>
                                        <p class="card-text text-muted small mb-0">
                                            <span class="me-3"><strong><?php echo $row['district_count']; ?></strong> Districts</span>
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
        </div>

        <!-- Right Sidebar -->
        <div class="col-md-3">
            <?php include 'right-sidebar.php'; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
