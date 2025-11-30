<?php
require_once 'config.php';
$pageTitle = 'All Districts';
include 'header.php';

$conn = getDB();

// Pagination
$perPage = 100;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$total = (int) $conn->query("SELECT COUNT(*) FROM districts")->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));

$stmt = $conn->prepare("SELECT d.id, d.name as district_name, s.name as state_name FROM districts d JOIN states s ON d.state_id = s.id ORDER BY s.name, d.name LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="container my-4">
    <div class="row">
        <div class="col-md-3"><?php include 'left-sidebar.php'; ?></div>
        <div class="col-md-6">
            <h2 class="mb-4">All Districts</h2>
            <div class="mb-3 px-3">
                <p class="text-muted">As of early to mid-2025, the number of districts in India is approximately 780 to 800, with sources citing figures like 780, 787, and 806. This number is constantly changing due to the creation of new districts for improved administration. The specific total can vary slightly depending on the most recent administrative updates.</p>
                <p class="mb-0"><strong>Current Range:</strong> The most frequently cited range is between 780 and 800 districts.</p>
            </div>
            <div class="list-group">
                <?php if (empty($rows)) { ?>
                    <div class="alert alert-secondary">No districts found.</div>
                <?php } else {
                    foreach ($rows as $row) {
                        $href = '/' . slugify($row['state_name']) . '/' . slugify($row['district_name']);
                        echo '<a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="' . $href . '">';
                        echo '<div><strong>' . htmlspecialchars($row['district_name']) . '</strong><br><small class="text-muted">' . htmlspecialchars($row['state_name']) . '</small></div>';
                        echo '</a>';
                    }
                }
                ?>
            </div>

            <!-- Pagination controls -->
            <?php if ($pages > 1): ?>
                <nav aria-label="District pagination" class="mt-3">
                    <ul class="pagination">
                        <?php if ($page > 1): ?>
                            <li class="page-item"><a class="page-link" href="/all-districts?page=<?php echo $page-1; ?>">&laquo; Prev</a></li>
                        <?php else: ?>
                            <li class="page-item disabled"><span class="page-link">&laquo; Prev</span></li>
                        <?php endif; ?>

                        <?php
                        $start = max(1, $page - 3);
                        $end = min($pages, $page + 3);
                        if ($start > 1) {
                            echo '<li class="page-item"><a class="page-link" href="/all-districts?page=1">1</a></li>';
                            if ($start > 2) echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
                        }
                        for ($p = $start; $p <= $end; $p++) {
                            if ($p == $page) {
                                echo '<li class="page-item active" aria-current="page"><span class="page-link">' . $p . '</span></li>';
                            } else {
                                echo '<li class="page-item"><a class="page-link" href="/all-districts?page=' . $p . '">' . $p . '</a></li>';
                            }
                        }
                        if ($end < $pages) {
                            if ($end < $pages - 1) echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
                            echo '<li class="page-item"><a class="page-link" href="/all-districts?page=' . $pages . '">' . $pages . '</a></li>';
                        }
                        ?>

                        <?php if ($page < $pages): ?>
                            <li class="page-item"><a class="page-link" href="/all-districts?page=<?php echo $page+1; ?>">Next &raquo;</a></li>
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

