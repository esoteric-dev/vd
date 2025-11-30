<?php
require_once 'config.php';
$pageTitle = 'District Details';
include 'header.php';

$conn = getDB();
$districtId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$district = $conn->prepare("SELECT d.id, d.name, s.id as state_id, s.name as state_name FROM districts d INNER JOIN states s ON d.state_id = s.id WHERE d.id = ?");
$district->execute([$districtId]);
$districtRow = $district->fetch(PDO::FETCH_ASSOC);

?>

<div class="container my-4">
    <div class="row">
        <div class="col-md-3">
            <?php include 'left-sidebar.php'; ?>
        </div>

        <div class="col-md-6">
            <?php if (!$districtRow): ?>
                <div class="alert alert-warning">District not found.</div>
            <?php else: ?>
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="/">Home</a></li>
                        <li class="breadcrumb-item"><a href="/">States</a></li>
                        <li class="breadcrumb-item"><a href="/<?php echo slugify($districtRow['state_name']); ?>"><?php echo htmlspecialchars($districtRow['state_name']); ?></a></li>
                        <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($districtRow['name']); ?> - Sub-Districts</li>
                    </ol>
                </nav>
                <h1 class="mb-4 fw-bold">Sub-District ( Tehsil ) List of <?php echo htmlspecialchars($districtRow['state_name']); ?></h1>
                <?php
                    // Prepare short lists for the intro paragraph (limit to 10 items each)
                    $tehsils = [];
                    $blocks = [];
                    $villages = [];

                    // Tehsils (sub-districts)
                    $hasTehsils = (bool) $conn->query("SHOW TABLES LIKE 'tehsils'")->fetchColumn();
                    if ($hasTehsils) {
                        $tq = $conn->prepare("SELECT id, name FROM tehsils WHERE district_id = ? ORDER BY name LIMIT 10");
                        $tq->execute([$districtId]);
                        while ($r = $tq->fetch(PDO::FETCH_ASSOC)) {
                            $tehsils[] = $r; // id, name
                        }
                    }

                    // Blocks
                    $hasBlocks = (bool) $conn->query("SHOW TABLES LIKE 'blocks'")->fetchColumn();
                    if ($hasBlocks) {
                        // ensure blocks table has district_id column
                        $colStmt = $conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'blocks' AND COLUMN_NAME = 'district_id'");
                        $colStmt->execute();
                        if ($colStmt->fetchColumn()) {
                            $bq = $conn->prepare("SELECT id, name FROM blocks WHERE district_id = ? ORDER BY name LIMIT 10");
                            $bq->execute([$districtId]);
                            while ($r = $bq->fetch(PDO::FETCH_ASSOC)) {
                                $blocks[] = $r;
                            }
                        }
                    }

                    // Villages (try district_id, otherwise join via blocks). Attempt to include tehsil info where possible.
                    $hasVillages = (bool) $conn->query("SHOW TABLES LIKE 'villages'")->fetchColumn();
                    if ($hasVillages) {
                        $vcol = $conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'villages' AND COLUMN_NAME = 'district_id'");
                        $vcol->execute();
                        if ($vcol->fetchColumn()) {
                            $vq = $conn->prepare("SELECT v.id, v.name, v.tehsil_id, t.name as tehsil_name FROM villages v LEFT JOIN tehsils t ON v.tehsil_id = t.id WHERE v.district_id = ? ORDER BY v.name LIMIT 10");
                            $vq->execute([$districtId]);
                            while ($r = $vq->fetch(PDO::FETCH_ASSOC)) {
                                $villages[] = $r; // id, name, tehsil_id, tehsil_name
                            }
                        } else {
                            // try join via blocks if possible
                            $vcol2 = $conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'villages' AND COLUMN_NAME = 'block_id'");
                            $vcol2->execute();
                            if ($vcol2->fetchColumn()) {
                                // ensure blocks.tehsil_id exists before selecting it
                                $blocksTehsilCol = $conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'blocks' AND COLUMN_NAME = 'tehsil_id'");
                                $blocksTehsilCol->execute();
                                if ($blocksTehsilCol->fetchColumn()) {
                                    $vq = $conn->prepare("SELECT v.id, v.name, b.tehsil_id, t.name as tehsil_name FROM villages v JOIN blocks b ON v.block_id = b.id LEFT JOIN tehsils t ON b.tehsil_id = t.id WHERE b.district_id = ? ORDER BY v.name LIMIT 10");
                                    $vq->execute([$districtId]);
                                    while ($r = $vq->fetch(PDO::FETCH_ASSOC)) {
                                        $villages[] = $r;
                                    }
                                } else {
                                    // blocks don't have tehsil_id: fetch villages by joining blocks but without tehsil info
                                    $vq = $conn->prepare("SELECT v.id, v.name FROM villages v JOIN blocks b ON v.block_id = b.id WHERE b.district_id = ? ORDER BY v.name LIMIT 10");
                                    $vq->execute([$districtId]);
                                    while ($r = $vq->fetch(PDO::FETCH_ASSOC)) {
                                        $villages[] = $r;
                                    }
                                }
                            }
                        }
                    }

                    // Build display HTML strings (links). Use pretty permalinks when possible, else fall back to direct detail pages.
                    $stateSlug = slugify($districtRow['state_name']);
                    $districtSlug = slugify($districtRow['name']);

                    $tehsilListParts = [];
                    foreach ($tehsils as $t) {
                        $href = '/' . $stateSlug . '/' . $districtSlug . '/' . slugify($t['name']);
                        $tehsilListParts[] = '<a href="' . $href . '">' . htmlspecialchars($t['name']) . '</a>';
                    }
                    $tehsilListText = $tehsilListParts ? implode(', ', $tehsilListParts) : '—';

                    $blockListParts = [];
                    foreach ($blocks as $b) {
                        // No dedicated block pretty route; link to district page (user can navigate to block from there)
                        $href = '/' . $stateSlug . '/' . $districtSlug;
                        $blockListParts[] = '<a href="' . $href . '">' . htmlspecialchars($b['name']) . '</a>';
                    }
                    $blockListText = $blockListParts ? implode(', ', $blockListParts) : '—';

                    $villageListParts = [];
                    foreach ($villages as $v) {
                        if (!empty($v['tehsil_id']) && !empty($v['tehsil_name'])) {
                            // we can build a pretty permalink including tehsil
                            $href = '/' . $stateSlug . '/' . $districtSlug . '/' . slugify($v['tehsil_name']) . '/' . slugify($v['name']);
                        } else {
                            // fallback to direct village detail with id
                            $href = '/village-detail.php?id=' . (int)$v['id'];
                        }
                        $villageListParts[] = '<a href="' . $href . '">' . htmlspecialchars($v['name']) . '</a>';
                    }
                    $villageListText = $villageListParts ? implode(', ', $villageListParts) : '—';

                    // Intro paragraph
                    ?>
                    <?php
                        $stateHref = '/' . $stateSlug;
                        $districtHref = '/' . $stateSlug . '/' . $districtSlug;
                    ?>
                    <div class="mb-3">
                        <p class="text-muted">
                            <a href="<?php echo htmlspecialchars($districtHref, ENT_QUOTES); ?>"><?php echo htmlspecialchars($districtRow['name']); ?></a> district is an important administrative district of <a href="<?php echo htmlspecialchars($stateHref, ENT_QUOTES); ?>"><?php echo htmlspecialchars($districtRow['state_name']); ?></a>, known for its geographical diversity, historical significance, and wide rural structure. On this page, you can find all the major administrative information related to <?php echo htmlspecialchars($districtRow['name']); ?> district, including the updated list of its Sub-Districts (Tehsils), Blocks and Villages. This data is prepared based on official government directories, so users get accurate and reliable information.
                        </p>
                    </div>
                    <?php
                // Check if a tehsils (sub-districts) table exists
                $hasTehsils = (bool) $conn->query("SHOW TABLES LIKE 'tehsils'")->fetchColumn();

                if ($hasTehsils) {
                    // Check whether blocks table has a tehsil_id column (blocks may not be associated to tehsils)
                    $blocksHasTehsil = false;
                    try {
                        $colStmt = $conn->prepare(
                            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'blocks' AND COLUMN_NAME = 'tehsil_id'"
                        );
                        $colStmt->execute();
                        $blocksHasTehsil = (bool) $colStmt->fetchColumn();
                    } catch (Exception $e) {
                        // If INFORMATION_SCHEMA isn't accessible for some reason, assume no tehsil column
                        $blocksHasTehsil = false;
                    }

                    if ($blocksHasTehsil) {
                        // Fetch tehsils for this district and compute block/village counts by tehsil
                        // Use explicit counts from child tables (blocks, villages) to avoid forward-reference aliases
                        $stmt = $conn->prepare(
                            "SELECT t.id, t.name,
                                (SELECT COUNT(*) FROM blocks b WHERE b.tehsil_id = t.id) AS block_count,
                                (SELECT COUNT(*) FROM villages v WHERE v.tehsil_id = t.id) AS village_count
                            FROM tehsils t WHERE t.district_id = ? ORDER BY t.name"
                        );
                        $stmt->execute([$districtId]);
                        $note = '';
                    } else {
                        // Blocks aren't linked to tehsils. Show tehsils but warn that block/village counts are aggregated at district-level.
                        $stmt = $conn->prepare(
                            "SELECT id, name,
                                0 as block_count,
                                0 as village_count
                            FROM tehsils WHERE district_id = ? ORDER BY name"
                        );
                        $stmt->execute([$districtId]);
                        $note = '<div class="mb-3"><small class="text-muted">Blocks are not associated with Tehsils in this database — per-Tehsil block/village counts are unavailable.</small></div>';
                    }

                } else {
                    // Fallback: show blocks as sub-districts if no tehsils table
                    $stmt = $conn->prepare("SELECT id, name, village_count FROM blocks WHERE district_id = ? ORDER BY name");
                    $stmt->execute([$districtId]);
                    $note = '<div class="mb-3"><small class="text-muted">Sub-district (tehsil) table not available — showing Blocks instead.</small></div>';
                }

                echo $note;
                ?>

                <div class="row states-grid">
                    <?php
                    $i = 1;
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    ?>
                    <div class="col-12 mb-3">
                        <?php
                        // Link to tehsil-detail or block-detail using pretty permalink
                        if ($hasTehsils) {
                            $href = '/' . slugify($districtRow['state_name']) . '/' . slugify($districtRow['name']) . '/' . slugify($row['name']);
                        } else {
                            $href = '/' . slugify($districtRow['state_name']) . '/' . slugify($districtRow['name']) . '/' . slugify($row['name']);
                        }
                        ?>
                        <a href="<?php echo $href; ?>" class="text-reset text-decoration-none d-block" aria-label="Open details for <?php echo htmlspecialchars($row['name']); ?>">
                            <div class="card state-card h-100 shadow-sm hover-shadow">
                                <div class="card-body">
                                    <div class="state-meta-grid">
                                        <div>
                                            <span class="state-number-badge"><?php echo $i; ?></span>
                                        </div>
                                        <div class="meta-content">
                                            <div class="d-flex align-items-center gap-2 mb-1">
                                                <i class="fas fa-map fa-fw text-primary"></i>
                                                <h5 class="card-title mb-0"><?php echo htmlspecialchars($row['name']); ?></h5>
                                            </div>
                                            <p class="card-text small mb-0">
                                                <?php if ($hasTehsils) { ?>
                                                    <span class="me-3"><strong><?php echo $row['block_count']; ?></strong> Blocks</span>
                                                    <span><strong><?php echo $row['village_count']; ?></strong> Villages</span>
                                                <?php } else { ?>
                                                    <span><strong><?php echo $row['village_count']; ?></strong> Villages</span>
                                                <?php } ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php $i++; } ?>
                </div>

                <!-- Outro paragraph: brief summary about the district page -->
                <div class="mt-4">
                    <p class="text-muted">
                        This page gives you a clear and structured view of <?php echo htmlspecialchars($districtRow['name']); ?> district&rsquo;s administrative details, helping students, researchers, and general users find reliable information easily. As more official data becomes available, the list of Sub-Districts, Blocks, and Villages will be updated regularly. Stay connected to explore accurate district-wise information across <?php echo htmlspecialchars($districtRow['state_name']); ?> and other Indian states.
                    </p>
                </div>

            <?php endif; ?>
        </div>

        <div class="col-md-3">
            <?php include 'right-sidebar.php'; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
