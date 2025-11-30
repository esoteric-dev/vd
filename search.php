<?php
require_once 'config.php';
$pageTitle = 'Search';
include 'header.php';

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$results = [
    'states' => [],
    'districts' => [],
    'tehsils' => [],
    'blocks' => [],
    'villages' => []
];

if ($q !== '') {
    $db = getDB();
    $like = '%' . $q . '%';

    // States
    $stmt = $db->prepare("SELECT id,name FROM states WHERE name LIKE ? ORDER BY name LIMIT 10");
    $stmt->execute([$like]);
    $results['states'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Districts (include state name)
    $stmt = $db->prepare("SELECT d.id,d.name,d.state_id,s.name AS state_name FROM districts d LEFT JOIN states s ON d.state_id = s.id WHERE d.name LIKE ? ORDER BY d.name LIMIT 10");
    $stmt->execute([$like]);
    $results['districts'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Tehsils (include district + state)
    $stmt = $db->prepare("SELECT t.id,t.name,t.district_id,d.name AS district_name,s.id AS state_id,s.name AS state_name FROM tehsils t LEFT JOIN districts d ON t.district_id = d.id LEFT JOIN states s ON d.state_id = s.id WHERE t.name LIKE ? ORDER BY t.name LIMIT 10");
    $stmt->execute([$like]);
    $results['tehsils'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Blocks (include district + state if available)
    $stmt = $db->prepare("SELECT b.id,b.name,b.district_id,d.name AS district_name,s.id AS state_id,s.name AS state_name FROM blocks b LEFT JOIN districts d ON b.district_id = d.id LEFT JOIN states s ON d.state_id = s.id WHERE b.name LIKE ? ORDER BY b.name LIMIT 10");
    $stmt->execute([$like]);
    $results['blocks'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Villages (include tehsil/district/state where possible)
    $stmt = $db->prepare("SELECT v.id,v.name,v.tehsil_id,v.district_id, t.name AS tehsil_name, d.name AS district_name, s.name AS state_name FROM villages v LEFT JOIN tehsils t ON v.tehsil_id = t.id LEFT JOIN districts d ON COALESCE(v.district_id,t.district_id,d.id) = d.id LEFT JOIN states s ON d.state_id = s.id WHERE v.name LIKE ? ORDER BY v.name LIMIT 20");
    $stmt->execute([$like]);
    $results['villages'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="container my-4">
    <div class="row">
        <div class="col-md-3">
            <?php include 'left-sidebar.php'; ?>
        </div>
        <div class="col-md-6">
            <h1 class="mb-3">Search Results</h1>

            <form class="mb-4" action="/search.php" method="get">
                <div class="input-group">
                    <input type="search" name="q" class="form-control" placeholder="Search for State, District, Block, Village" value="<?php echo htmlspecialchars($q); ?>">
                    <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Search</button>
                </div>
            </form>

            <?php if ($q === ''): ?>
                <div class="alert alert-info">Enter a search term to look up states, districts, tehsils, blocks or villages.</div>
            <?php else: ?>

                <div class="mb-4">
                    <h5>States</h5>
                    <?php if (count($results['states']) === 0) echo '<div class="text-muted">No states found.</div>'; ?>
                    <ul class="list-group mb-2">
                        <?php foreach ($results['states'] as $s): ?>
                            <li class="list-group-item"><a href="/state-detail.php?id=<?php echo (int)$s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="mb-4">
                    <h5>Districts</h5>
                    <?php if (count($results['districts']) === 0) echo '<div class="text-muted">No districts found.</div>'; ?>
                    <ul class="list-group mb-2">
                        <?php foreach ($results['districts'] as $d): ?>
                            <li class="list-group-item"><a href="/district-detail.php?id=<?php echo (int)$d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></a>
                                <?php if (!empty($d['state_name'])) echo ' <small class="text-muted">— ' . htmlspecialchars($d['state_name']) . '</small>'; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="mb-4">
                    <h5>Sub-districts (Tehsils)</h5>
                    <?php if (count($results['tehsils']) === 0) echo '<div class="text-muted">No sub-districts found.</div>'; ?>
                    <ul class="list-group mb-2">
                        <?php foreach ($results['tehsils'] as $t): ?>
                            <li class="list-group-item"><a href="/tehsil-detail.php?id=<?php echo (int)$t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></a>
                                <?php if (!empty($t['district_name'])) echo ' <small class="text-muted">— ' . htmlspecialchars($t['district_name']) . (!empty($t['state_name']) ? ', ' . htmlspecialchars($t['state_name']) : '') . '</small>'; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="mb-4">
                    <h5>Blocks</h5>
                    <?php if (count($results['blocks']) === 0) echo '<div class="text-muted">No blocks found.</div>'; ?>
                    <ul class="list-group mb-2">
                        <?php foreach ($results['blocks'] as $b): ?>
                            <li class="list-group-item"><a href="/all-blocks.php?district_id=<?php echo (int)$b['district_id']; ?>#block-<?php echo (int)$b['id']; ?>"><?php echo htmlspecialchars($b['name']); ?></a>
                                <?php if (!empty($b['district_name'])) echo ' <small class="text-muted">— ' . htmlspecialchars($b['district_name']) . (!empty($b['state_name']) ? ', ' . htmlspecialchars($b['state_name']) : '') . '</small>'; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="mb-4">
                    <h5>Villages</h5>
                    <?php if (count($results['villages']) === 0) echo '<div class="text-muted">No villages found.</div>'; ?>
                    <ul class="list-group mb-2">
                        <?php foreach ($results['villages'] as $v): ?>
                            <li class="list-group-item"><a href="/village-detail.php?id=<?php echo (int)$v['id']; ?>"><?php echo htmlspecialchars($v['name']); ?></a>
                                <?php
                                    $ctx = [];
                                    if (!empty($v['tehsil_name'])) $ctx[] = $v['tehsil_name'];
                                    if (!empty($v['district_name'])) $ctx[] = $v['district_name'];
                                    if (!empty($v['state_name'])) $ctx[] = $v['state_name'];
                                    if ($ctx) echo ' <small class="text-muted">— ' . htmlspecialchars(implode(', ', $ctx)) . '</small>';
                                ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <?php include 'right-sidebar.php'; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
