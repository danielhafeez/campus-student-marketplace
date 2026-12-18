<?php
require_once '../config/db.php';

if (!isAdmin()) {
    header("Location: login.php");
    exit();
}

$query = "SELECT p.*, u.full_name as seller, c.name as category 
          FROM products p 
          JOIN users u ON p.user_id = u.id 
          JOIN categories c ON p.category_id = c.id 
          ORDER BY p.created_at DESC";
$products = $pdo->query($query)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Listings | Admin Console</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { min-height: 100vh; background: #2c3e50; color: white; }
        .sidebar .nav-link { color: rgba(255,255,255,0.7); }
        .sidebar .nav-link.active { color: white; background: rgba(255,255,255,0.1); }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-3 col-lg-2 p-0 sidebar">
                <div class="p-4"><h5 class="fw-bold">AdminPanel</h5></div>
                <ul class="nav flex-column">
                    <li class="nav-item"><a class="nav-link py-3 px-4 d-flex align-items-center gap-2" href="dashboard.php"><i data-lucide="layout-dashboard" size="18"></i> Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link py-3 px-4 d-flex align-items-center gap-2" href="users.php"><i data-lucide="users" size="18"></i> Manage Students</a></li>
                    <li class="nav-item"><a class="nav-link active py-3 px-4 d-flex align-items-center gap-2" href="products.php"><i data-lucide="shopping-cart" size="18"></i> All Listings</a></li>
                    <li class="nav-item mt-4"><a class="nav-link text-danger py-3 px-4 d-flex align-items-center gap-2" href="logout.php"><i data-lucide="log-out" size="18"></i> Logout</a></li>
                </ul>
            </div>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Products</li>
                    </ol>
                </nav>

                <h1 class="h2 mb-4">Product Moderation</h1>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Preview</th>
                                        <th>Title</th>
                                        <th>Seller</th>
                                        <th>Price</th>
                                        <th>Status</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $p): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <?php 
                                                    $img = imageUrl($p['image_path'], 'https://placehold.co/40x40?text=-', '../');
                                                ?>
                                                <img src="<?php echo e($img); ?>" alt="" class="rounded" style="width: 40px; height: 40px; object-fit: cover;">
                                            </td>
                                            <td>
                                                <div class="fw-bold"><?php echo e($p['title']); ?></div>
                                                <div class="text-muted small"><?php echo e($p['category']); ?></div>
                                            </td>
                                            <td><?php echo e($p['seller']); ?></td>
                                            <td>RM <?php echo number_format($p['price'], 2); ?></td>
                                            <td>
                                                <?php if ($p['status'] === 'active'): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-dark"><?php echo ucfirst($p['status']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-4">
                                                <a href="../product.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary" target="_blank">View</a>
                                                <a href="delete_product.php?id=<?php echo $p['id']; ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Remove this listing?')">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>
