<!-- Reusable Navigation Menu (used in header.php and other includes) -->
<nav class="navbar navbar-expand-md navbar-light p-0">
    <div class="container-fluid p-0">
        <button class="navbar-toggler ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#headerNav" aria-controls="headerNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-end" id="headerNav">
            <ul class="navbar-nav align-items-center">
                <li class="nav-item"><a class="nav-link" href="/">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="/states.php">States</a></li>
                <li class="nav-item"><a class="nav-link" href="/all-districts.php">All Districts</a></li>
                <li class="nav-item"><a class="nav-link" href="/all-tehsils.php">All Tehsils</a></li>
                <li class="nav-item"><a class="nav-link" href="/all-blocks.php">All Blocks</a></li>
                <li class="nav-item"><a class="nav-link" href="/all-villages.php">All Villages</a></li>
            </ul>
            <form class="d-flex ms-3" role="search" action="/search.php" method="get">
                <div class="input-group">
                    <input class="form-control rounded-pill" type="search" name="q" placeholder="Search for State, District, Block, Village" aria-label="Search" value="<?php echo isset($_GET['q'])?htmlspecialchars($_GET['q']):''; ?>">
                    <button class="btn btn-primary rounded-pill ms-2" type="submit"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>
    </div>
</nav>
