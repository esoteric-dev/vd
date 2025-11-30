<div class="right-sidebar">
        <!-- Sidebar Search (placed above Advertisement) -->
        <div class="card mb-4">
            <div class="card-body">
                <form action="search.php" method="GET" class="d-flex">
                    <div class="w-100 d-flex align-items-center">
                        <input type="text" name="q" class="form-control rounded-pill" placeholder="Search for State, District, Block or Village...">
                        <button class="btn btn-primary d-none d-md-inline ms-2" type="submit"><i class="fas fa-search"></i></button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Advertisement -->
        <div class="card mb-4">
            <div class="card-body text-center bg-light">
                <h6 class="text-muted">Advertisement</h6>
                <div class="ad-placeholder bg-secondary text-white p-5 rounded">
                    300 x 250
                </div>
            </div>
        </div>

        <!-- Popular Districts -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h6 class="mb-0"><i class="fas fa-fire"></i> Popular Districts</h6>
            </div>
            <div class="list-group list-group-flush">
                <?php
                $conn = getDB();
                $stmt = $conn->query("SELECT d.id, d.name, s.name as state_name FROM districts d INNER JOIN states s ON d.state_id = s.id ORDER BY RAND() LIMIT 5");
                while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    echo '<a href="/' . slugify($row['state_name']) . '/' . slugify($row['name']) . '" class="list-group-item list-group-item-action">';
                    echo '<i class="fas fa-map-pin text-primary"></i> ' . htmlspecialchars($row['name']) . ', ' . htmlspecialchars($row['state_name']);
                    echo '</a>';
                }
                ?>
            </div>
        </div>

        <!-- Useful Links -->
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h6 class="mb-0"><i class="fas fa-link"></i> Useful Links</h6>
            </div>
            <div class="list-group list-group-flush">
                <a href="#" class="list-group-item list-group-item-action">Census India</a>
                <a href="#" class="list-group-item list-group-item-action">Ministry of Rural Development</a>
                <a href="#" class="list-group-item list-group-item-action">Digital India</a>
                <a href="#" class="list-group-item list-group-item-action">Panchayati Raj</a>
            </div>
        </div>

        <!-- Latest Updates -->
        <div class="card">
            <div class="card-header bg-danger text-white">
                <h6 class="mb-0"><i class="fas fa-bell"></i> Latest Updates</h6>
            </div>
            <div class="card-body">
                <div class="small">
                    <p class="mb-2"><i class="fas fa-calendar"></i> <strong>Dec 15, 2024</strong></p>
                    <p>New villages added in Uttar Pradesh</p>
                    <hr>
                    <p class="mb-2"><i class="fas fa-calendar"></i> <strong>Dec 10, 2024</strong></p>
                    <p>District data updated for Maharashtra</p>
                </div>
            </div>
        </div>
    </div>
