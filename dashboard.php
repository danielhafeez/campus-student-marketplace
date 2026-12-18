<?php
require_once 'config/db.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user products
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                       FROM products p 
                       JOIN categories c ON p.category_id = c.id 
                       WHERE p.user_id = ? 
                       ORDER BY p.created_at DESC");
$stmt->execute([$user_id]);
$products = $stmt->fetchAll();

// Statistics
$active_count = 0;
$sold_count = 0;
foreach ($products as $p) {
    if ($p['status'] === 'active') $active_count++;
    if ($p['status'] === 'sold') $sold_count++;
}

$pageTitle = "My Dashboard";
include 'includes/header.php';
?>

<div class="row align-items-center mb-4">
    <div class="col-md-8">
        <h2>Welcome back, <?php echo e($_SESSION['user_name']); ?>!</h2>
        <p class="text-muted">Manage your marketplace listings and account settings.</p>
    </div>
    <div class="col-md-4 text-md-end">
        <a href="add_product.php" class="btn btn-primary d-inline-flex align-items-center gap-2">
            <i data-lucide="plus-circle" size="18"></i> Post New Item
        </a>
    </div>
</div>

<!-- Stats Row -->
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card p-3 border-start border-primary border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small text-uppercase fw-bold">Active Listings</div>
                    <div class="h3 mb-0"><?php echo $active_count; ?></div>
                </div>
                <div class="bg-primary bg-opacity-10 p-3 rounded text-primary">
                    <i data-lucide="tag" size="24"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 border-start border-success border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small text-uppercase fw-bold">Items Sold</div>
                    <div class="h3 mb-0"><?php echo $sold_count; ?></div>
                </div>
                <div class="bg-success bg-opacity-10 p-3 rounded text-success">
                    <i data-lucide="check-circle" size="24"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 border-start border-info border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small text-uppercase fw-bold">User since</div>
                    <div class="h3 mb-0"><?php echo date('M Y'); ?></div>
                </div>
                <div class="bg-info bg-opacity-10 p-3 rounded text-info">
                    <i data-lucide="calendar" size="24"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- My Listings Table -->
<div class="card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0">My Marketplace Listings</h5>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                Filter by Status
            </button>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="#">All</a></li>
                <li><a class="dropdown-item" href="#">Active</a></li>
                <li><a class="dropdown-item" href="#">Sold</a></li>
            </ul>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Item</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <p class="text-muted mb-0">You haven't posted any items yet.</p>
                                <a href="add_product.php" class="btn btn-link">Post your first item now</a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <?php 
                                            $img = imageUrl($product['image_path'], 'https://placehold.co/50x50?text=No+Image');
                                        ?>
                                        <img src="<?php echo e($img); ?>" alt="" class="rounded" style="width: 40px; height: 40px; object-fit: cover;">
                                        <div class="fw-bold"><?php echo e($product['title']); ?></div>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark"><?php echo e($product['category_name']); ?></span></td>
                                <td>RM <?php echo number_format($product['price'], 2); ?></td>
                                <td>
                                    <?php if ($product['status'] === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success">Active</span>
                                    <?php elseif ($product['status'] === 'sold'): ?>
                                        <span class="badge bg-secondary-subtle text-secondary">Sold</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger">Removed</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($product['created_at'])); ?></td>
                                <td class="text-end pe-4">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown">
                                            <i data-lucide="more-horizontal" size="16"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><a class="dropdown-item" href="product.php?id=<?php echo $product['id']; ?>"><i data-lucide="eye" size="14" class="me-2"></i> View</a></li>
                                            <li><a class="dropdown-item" href="edit_product.php?id=<?php echo $product['id']; ?>"><i data-lucide="edit" size="14" class="me-2"></i> Edit</a></li>
                                            <?php if ($product['status'] === 'active'): ?>
                                                <li><a class="dropdown-item text-success" href="mark_as_sold.php?id=<?php echo $product['id']; ?>"><i data-lucide="check" size="14" class="me-2"></i> Mark as Sold</a></li>
                                            <?php endif; ?>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="delete_product.php?id=<?php echo $product['id']; ?>" onclick="return confirm('Are you sure you want to delete this listing?')"><i data-lucide="trash-2" size="14" class="me-2"></i> Delete</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
