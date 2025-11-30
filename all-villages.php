<?php
require_once 'config.php';
$pageTitle = 'All Villages';
include 'header.php';

$conn = getDB();
$hasVillages = (bool) $conn->query("SHOW TABLES LIKE 'villages'")->fetchColumn();

// Pagination
$perPage = 100;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

if ($hasVillages) {
    $total = (int) $conn->query("SELECT COUNT(*) FROM villages")->fetchColumn();
    $pages = max(1, (int) ceil($total / $perPage));

    // Detect which columns exist to build a safe query
    $colStmt = $conn->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'villages'");
    $colStmt->execute();
    $cols = $colStmt->fetchAll(PDO::FETCH_COLUMN);
    $has_tehsil_col = in_array('tehsil_id', $cols);
    $has_district_col = in_array('district_id', $cols);
    $has_block_col = in_array('block_id', $cols);

    if ($has_district_col) {
        // villages have district_id directly
        $sql = "SELECT v.id, v.name as village_name, s.name as state_name, d.name as district_name, t.name as tehsil_name FROM villages v LEFT JOIN districts d ON v.district_id = d.id LEFT JOIN states s ON d.state_id = s.id LEFT JOIN tehsils t ON v.tehsil_id = t.id ORDER BY s.name, d.name, t.name, v.name LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
    } elseif ($has_tehsil_col) {
        // villages link to tehsils
        $sql = "SELECT v.id, v.name as village_name, s.name as state_name, d.name as district_name, t.name as tehsil_name FROM villages v LEFT JOIN tehsils t ON v.tehsil_id = t.id LEFT JOIN districts d ON t.district_id = d.id LEFT JOIN states s ON d.state_id = s.id ORDER BY s.name, d.name, t.name, v.name LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
    } elseif ($has_block_col) {
        // villages link to blocks; attempt to join blocks->districts->states
        $blocksTehsil = (bool) $conn->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'blocks' AND COLUMN_NAME = 'tehsil_id'")->fetchColumn();
        if ($blocksTehsil) {
            $sql = "SELECT v.id, v.name as village_name, s.name as state_name, d.name as district_name, t.name as tehsil_name FROM villages v LEFT JOIN blocks b ON v.block_id = b.id LEFT JOIN tehsils t ON b.tehsil_id = t.id LEFT JOIN districts d ON t.district_id = d.id LEFT JOIN states s ON d.state_id = s.id ORDER BY s.name, d.name, t.name, v.name LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
        } else {
            // fallback: select village name only
            $sql = "SELECT v.id, v.name as village_name, NULL as state_name, NULL as district_name, NULL as tehsil_name FROM villages v ORDER BY v.name LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
        }
    } else {
        // fallback safe select
        $sql = "SELECT v.id, v.name as village_name, NULL as state_name, NULL as district_name, NULL as tehsil_name FROM villages v ORDER BY v.name LIMIT " . (int)$perPage . " OFFSET " . (int)$offset;
    }

    $stmt = $conn->query($sql);
}
?>
<div class="container my-4">
    <div class="row">
        <div class="col-md-3"><?php include 'left-sidebar.php'; ?></div>
        <div class="col-md-6">
            <h2 class="mb-4">All Villages</h2>
            <?php if (!$hasVillages) : ?>
                <div class="alert alert-info">No `villages` table found in the database.</div>
            <?php else: ?>
            <div class="list-group">
                <?php $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (empty($rows)) { ?>
                    <div class="alert alert-secondary">No villages found.</div>
                <?php } else {
                    foreach ($rows as $row) {
                        // build best-effort pretty URL if state/district/tehsil present
                        $href = '/';
                        if (!empty($row['state_name']) && !empty($row['district_name']) && !empty($row['tehsil_name'])) {
                            $href = '/' . slugify($row['state_name']) . '/' . slugify($row['district_name']) . '/' . slugify($row['tehsil_name']) . '/' . slugify($row['village_name']);
                        }
                        echo '<a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="' . $href . '">';
                        echo '<div><strong>' . htmlspecialchars($row['village_name']) . '</strong><br><small class="text-muted">' . htmlspecialchars(trim((($row['tehsil_name']?:'') . ' ' . ($row['district_name']?:'') . ' ' . ($row['state_name']?:'')))) . '</small></div>';
                        echo '</a>';
                    }
                }
                ?>
            </div>

            <!-- Pagination controls -->
            <?php if ($pages > 1): ?>
                <nav aria-label="Villages pagination" class="mt-3">
                    <ul class="pagination">
                        <?php if ($page > 1): ?>
                            <li class="page-item"><a class="page-link" href="/all-villages?page=<?php echo $page-1; ?>">&laquo; Prev</a></li>
                        <?php else: ?>
                            <li class="page-item disabled"><span class="page-link">&laquo; Prev</span></li>
                        <?php endif; ?>
                        <?php
                        $start = max(1, $page - 3);
                        $end = min($pages, $page + 3);
                        if ($start > 1) {
                            echo '<li class="page-item"><a class="page-link" href="/all-villages?page=1">1</a></li>';
                            if ($start > 2) echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
                        }
                        for ($p = $start; $p <= $end; $p++) {
                            if ($p == $page) {
                                echo '<li class="page-item active" aria-current="page"><span class="page-link">' . $p . '</span></li>';
                            } else {
                                echo '<li class="page-item"><a class="page-link" href="/all-villages?page=' . $p . '">' . $p . '</a></li>';
                            }
                        }
                        if ($end < $pages) {
                            if ($end < $pages - 1) echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
                            echo '<li class="page-item"><a class="page-link" href="/all-villages?page=' . $pages . '">' . $pages . '</a></li>';
                        }
                        ?>

                        <?php if ($page < $pages): ?>
                            <li class="page-item"><a class="page-link" href="/all-villages?page=<?php echo $page+1; ?>">Next &raquo;</a></li>
                        <?php else: ?>
                            <li class="page-item disabled"><span class="page-link">Next &raquo;</span></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>

            <?php endif; ?>
        </div>
        <div class="col-md-3"><?php include 'right-sidebar.php'; ?></div>
    </div>
    </div>

<?php include 'footer.php';

