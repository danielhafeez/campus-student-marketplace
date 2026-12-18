<?php
require_once '../config/db.php';

if (!isAdmin()) {
    header("Location: login.php");
    exit();
}

// Stats
$user_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$product_count = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$active_products = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();
$recent_products = $pdo->query("SELECT p.*, u.full_name as seller 
                               FROM products p 
                               JOIN users u ON p.user_id = u.id 
                               ORDER BY p.created_at DESC LIMIT 5")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Campus Marketplace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { background-color: #f8fafc; font-family: 'Inter', sans-serif; }
        .sidebar { min-height: 100vh; background: #0f172a; color: white; border-right: 1px solid #1e293b; }
        .sidebar .nav-link { color: #94a3b8; font-weight: 500; padding: 0.8rem 1.5rem; transition: all 0.2s; }
        .sidebar .nav-link:hover { color: white; background: rgba(255,255,255,0.05); }
        .sidebar .nav-link.active { color: white; background: #4f46e5; }
        .card { border: 1px solid #e2e8f0; border-radius: 1rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .btn-primary { background-color: #4f46e5; border-color: #4f46e5; border-radius: 0.5rem; }
        .stats-icon { width: 48px; height: 48px; display: flex; align-items: center; justify-content: center; border-radius: 12px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse p-0">
                <div class="p-4">
                    <h5 class="fw-bold mb-0">AdminPanel</h5>
                </div>
                <ul class="nav flex-column mt-3">
                    <li class="nav-item">
                        <a class="nav-link active py-3 px-4 d-flex align-items-center gap-2" href="dashboard.php">
                            <i data-lucide="layout-dashboard" size="18"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-3 px-4 d-flex align-items-center gap-2" href="users.php">
                            <i data-lucide="users" size="18"></i> Manage Students
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link py-3 px-4 d-flex align-items-center gap-2" href="products.php">
                            <i data-lucide="shopping-cart" size="18"></i> All Listings
                        </a>
                    </li>
                    <li class="nav-item mt-4">
                        <a class="nav-link text-danger py-3 px-4 d-flex align-items-center gap-2" href="logout.php">
                            <i data-lucide="log-out" size="18"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">System Overview</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="../index.php" class="btn btn-sm btn-outline-secondary" target="_blank">View Live Site</a>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="card p-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-primary bg-opacity-10 p-3 rounded text-primary">
                                    <i data-lucide="users" size="24"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Total Students</h6>
                                    <h3 class="mb-0"><?php echo $user_count; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card p-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-success bg-opacity-10 p-3 rounded text-success">
                                    <i data-lucide="package" size="24"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Total Products</h6>
                                    <h3 class="mb-0"><?php echo $product_count; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card p-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-warning bg-opacity-10 p-3 rounded text-warning">
                                    <i data-lucide="activity" size="24"></i>
                                </div>
                                <div>
                                    <h6 class="text-muted mb-1">Active Listings</h6>
                                    <h3 class="mb-0"><?php echo $active_products; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card border-0 mb-4">
                            <div class="card-header bg-white py-3">
                                <h5 class="mb-0">Recent Product Listings</h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Product</th>
                                                <th>Seller</th>
                                                <th>Price</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_products as $rp): ?>
                                                <tr>
                                                    <td><?php echo e($rp['title']); ?></td>
                                                    <td><?php echo e($rp['seller']); ?></td>
                                                    <td>RM <?php echo number_format($rp['price'], 2); ?></td>
                                                    <td>
                                                        <a href="delete_product.php?id=<?php echo $rp['id']; ?>" 
                                                           class="btn btn-sm btn-outline-danger"
                                                           onclick="return confirm('Remove inappropriate product?')">Delete</a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0">
                            <div class="card-header bg-white py-3">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="users.php" class="btn btn-light text-start p-3 d-flex align-items-center gap-2">
                                        <i data-lucide="user-plus" size="18"></i> View All Users
                                    </a>
                                    <a href="products.php" class="btn btn-light text-start p-3 d-flex align-items-center gap-2">
                                        <i data-lucide="search" size="18"></i> Moderation Queue
                                    </a>
                                    <button class="btn btn-light text-start p-3 d-flex align-items-center gap-2" disabled>
                                        <i data-lucide="settings" size="18"></i> System Settings
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>lucide.createIcons();</script>
</body>
</html>
