<?php
require_once 'config/db.php';

// Pagination and Filters
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? $_GET['search'] : '';

$query = "SELECT p.*, c.name as category_name, u.full_name as seller_name 
          FROM products p 
          JOIN categories c ON p.category_id = c.id 
          JOIN users u ON p.user_id = u.id 
          WHERE p.status = 'active'";

$params = [];

if ($category_id > 0) {
    $query .= " AND p.category_id = ?";
    $params[] = $category_id;
}

if (!empty($search)) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY p.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories for sidebar
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

$pageTitle = "UKLynk - Campus Student Marketplace";
include 'includes/header.php';
?>

<div class="row">
    <!-- Sidebar Filters -->
    <div class="col-md-3 mb-4">
        <div class="sidebar mb-4 shadow-sm border-0">
            <div class="sidebar-heading">Search Listings</div>
            <form action="index.php" method="GET">
                <div class="input-group">
                    <input type="text" name="search" class="form-control border-light bg-light" placeholder="Search..." value="<?php echo e($search); ?>">
                    <button class="btn btn-primary" type="submit"><i data-lucide="search" size="16"></i></button>
                </div>
            </form>
        </div>

        <div class="sidebar shadow-sm border-0">
            <div class="sidebar-heading">Browse Categories</div>
            <div class="list-group list-group-flush">
                <a href="index.php" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between <?php echo $category_id === 0 ? 'active' : ''; ?>">
                    <span>All Items</span>
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="index.php?category=<?php echo $cat['id']; ?>&search=<?php echo e($search); ?>" 
                       class="list-group-item list-group-item-action d-flex align-items-center justify-content-between <?php echo $category_id === $cat['id'] ? 'active' : ''; ?>">
                        <span class="d-flex align-items-center gap-2">
                            <i data-lucide="<?php echo $cat['icon']; ?>" size="16"></i> <?php echo e($cat['name']); ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <div class="mt-4 pt-4 border-top">
                <a href="add_product.php" class="btn btn-primary w-full shadow-sm">
                    <i data-lucide="plus" size="18"></i> Sell Something
                </a>
            </div>
        </div>
    </div>

    <!-- Product Grid -->
    <div class="col-md-9">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="fw-bold mb-1">
                    <?php 
                    if ($category_id > 0) {
                        $cat_stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
                        $cat_stmt->execute([$category_id]);
                        echo e($cat_stmt->fetchColumn());
                    } elseif (!empty($search)) {
                        echo "Search: '" . e($search) . "'";
                    } else {
                        echo "Recent Listings";
                    }
                    ?>
                </h2>
                <p class="text-muted small mb-0">Verified student listings within the campus network.</p>
            </div>
            <div class="text-muted small fw-medium"><?php echo count($products); ?> items found</div>
        </div>

        <?php if (empty($products)): ?>
            <div class="card p-5 text-center border-0 shadow-sm">
                <div class="py-4">
                    <i data-lucide="package-search" class="text-muted mb-3" style="width: 48px; height: 48px;"></i>
                    <h5 class="fw-bold">No results found</h5>
                    <p class="text-muted">Try adjusting your filters or search keywords.</p>
                    <a href="index.php" class="btn btn-primary mt-3">Clear all filters</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-3 g-4">
                <?php foreach ($products as $product): ?>
                    <div class="col">
                        <div class="card h-100 border-0 shadow-sm">
                            <div class="position-relative">
                                <?php 
                                    $img = imageUrl($product['image_path'], 'https://placehold.co/400x300?text=No+Image');
                                ?>
                                <img src="<?php echo e($img); ?>" class="product-img card-img-top" alt="<?php echo e($product['title']); ?>">
                                <div class="position-absolute top-0 start-0 m-3">
                                    <span class="badge bg-white text-muted shadow-sm px-2 py-1" style="font-size: 10px; font-weight: 700;"><?php echo strtoupper(e($product['category_name'])); ?></span>
                                </div>
                            </div>
                            <div class="card-body p-4 flex-grow-1 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title fw-bold text-dark mb-0 text-truncate" style="flex: 1;"><?php echo e($product['title']); ?></h5>
                                    <span class="price-tag ms-2">RM <?php echo number_format($product['price'], 2); ?></span>
                                </div>
                                <p class="card-text text-muted small mb-4 line-clamp-2"><?php echo e($product['description']); ?></p>
                                
                                <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                    <span class="text-muted" style="font-size: 10px; font-weight: 500;">Posted <?php echo date('M d', strtotime($product['created_at'])); ?></span>
                                    <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-light btn-sm fw-bold px-3 py-1.5" style="font-size: 11px;">View Detail</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
