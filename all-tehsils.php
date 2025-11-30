<?php
require_once 'config.php';
$pageTitle = 'All Sub-districts';
include 'header.php';

$conn = getDB();

// Pagination
$perPage = 100;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$total = (int) $conn->query("SELECT COUNT(*) FROM tehsils")->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));

// Fetch districts and states maps to avoid JOIN issues and ensure stable rendering
$districts = [];
$dRows = $conn->query("SELECT id, name, state_id FROM districts")->fetchAll(PDO::FETCH_ASSOC);
foreach ($dRows as $d) $districts[$d['id']] = $d;
$states = [];
$sRows = $conn->query("SELECT id, name FROM states")->fetchAll(PDO::FETCH_ASSOC);
foreach ($sRows as $s) $states[$s['id']] = $s['name'];

$limit = (int)$perPage;
$off = (int)$offset;
$sql = "SELECT id, name, district_id FROM tehsils ORDER BY name LIMIT $limit OFFSET $off";
$tehsilStmt = $conn->query($sql);
?>
<div class="container my-4">
    <div class="row">
        <div class="col-md-3"><?php include 'left-sidebar.php'; ?></div>
        <div class="col-md-6">
            <h2 class="mb-4">All Sub-districts (Tehsils)</h2>
            <p class="text-muted">There are over 7,200 sub-districts in India, though the exact number is difficult to pinpoint as it changes with the creation of new administrative divisions. These sub-districts have different names across the country, such as mandal, tehsil, taluk, circle, or sub-division.</p>
            <div class="list-group">
                <?php $rows = $tehsilStmt->fetchAll(PDO::FETCH_ASSOC);
                // render using district/state maps
                if (empty($rows)) { ?>
                    <div class="alert alert-secondary">No sub-districts found.</div>
                <?php } else {
                    foreach ($rows as $row) {
                        $districtName = isset($districts[$row['district_id']]) ? $districts[$row['district_id']]['name'] : '';
                        $stateName = '';
                        if (isset($districts[$row['district_id']]) && isset($states[$districts[$row['district_id']]['state_id']])) {
                            $stateName = $states[$districts[$row['district_id']]['state_id']];
                        }
                        $href = '/' . slugify($stateName) . '/' . slugify($districtName) . '/' . slugify($row['name']);
                        echo '<a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="' . $href . '">';
                        echo '<div><strong>' . htmlspecialchars($row['name']) . '</strong><br><small class="text-muted">' . htmlspecialchars($districtName) . ($stateName ? ', ' . htmlspecialchars($stateName) : '') . '</small></div>';
                        echo '</a>';
                    }
                }
                ?>
            </div>

            <!-- Pagination controls -->
            <?php if ($pages > 1): ?>
                <nav aria-label="Tehsil pagination" class="mt-3">
                    <ul class="pagination">
                        <?php if ($page > 1): ?>
                            <li class="page-item"><a class="page-link" href="/all-tehsils?page=<?php echo $page-1; ?>">&laquo; Prev</a></li>
                        <?php else: ?>
                            <li class="page-item disabled"><span class="page-link">&laquo; Prev</span></li>
                        <?php endif; ?>
                        <?php
                        $start = max(1, $page - 3);
                        $end = min($pages, $page + 3);
                        if ($start > 1) {
                            echo '<li class="page-item"><a class="page-link" href="/all-tehsils?page=1">1</a></li>';
                            if ($start > 2) echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
                        }
                        for ($p = $start; $p <= $end; $p++) {
                            if ($p == $page) {
                                echo '<li class="page-item active" aria-current="page"><span class="page-link">' . $p . '</span></li>';
                            } else {
                                echo '<li class="page-item"><a class="page-link" href="/all-tehsils?page=' . $p . '">' . $p . '</a></li>';
                            }
                        }
                        if ($end < $pages) {
                            if ($end < $pages - 1) echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
                            echo '<li class="page-item"><a class="page-link" href="/all-tehsils?page=' . $pages . '">' . $pages . '</a></li>';
                        }
                        ?>

                        <?php if ($page < $pages): ?>
                            <li class="page-item"><a class="page-link" href="/all-tehsils?page=<?php echo $page+1; ?>">Next &raquo;</a></li>
                        <?php else: ?>
                            <li class="page-item disabled"><span class="page-link">Next &raquo;</span></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
        <div class="col-md-3"><?php include 'right-sidebar.php'; ?></div>
    </div>
</div>

<?php include 'footer.php';

