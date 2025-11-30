<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
   

    <!-- Main Header -->
    <header class="main-header bg-white shadow-sm">
        <div class="container">
            <div class="row align-items-center py-3">
                <div class="col-md-4">
                    <div class="logo">
                        <a href="/" class="d-inline-block text-decoration-none">
                            <h2 class="mb-0">
                                <!-- External India flag image (use assets/images/india.svg so it can be swapped later) -->
                                <img src="/assets/images/india.svg" class="india-icon" alt="India" width="36" height="24" />
                                <span class="site-title"><?php echo SITE_NAME; ?></span>
                            </h2>
                        </a>
                        <p class="site-subtitle mb-0">Complete directory of Indian States, Districts,<br>Tehsils, Blocks and Villages</p>
                    </div>
                </div>
                
                <div class="col-md-8">
                    <?php include __DIR__ . '/menu.php'; ?>
                </div>
            </div>
        </div>
    </header>