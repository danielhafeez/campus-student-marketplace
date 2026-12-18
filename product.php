<?php
require_once 'config/db.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name, u.full_name as seller_name, u.email as seller_email, u.phone as seller_phone 
                       FROM products p 
                       JOIN categories c ON p.category_id = c.id 
                       JOIN users u ON p.user_id = u.id 
                       WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: index.php");
    exit();
}

$pageTitle = $product['title'];
include 'includes/header.php';
?>

<nav aria-label="breadcrumb" class="mb-4">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php">Marketplace</a></li>
    <li class="breadcrumb-item"><a href="index.php?category=<?php echo $product['category_id']; ?>"><?php echo e($product['category_name']); ?></a></li>
    <li class="breadcrumb-item active" aria-current="page"><?php echo e($product['title']); ?></li>
  </ol>
</nav>

<div class="row">
    <div class="col-md-7">
        <div class="card overflow-hidden">
            <?php 
                $img = imageUrl($product['image_path'], 'https://placehold.co/800x600?text=No+Image');
            ?>
            <img src="<?php echo e($img); ?>" class="img-fluid" alt="<?php echo e($product['title']); ?>" style="width: 100%; max-height: 500px; object-fit: contain; background: #eee;">
        </div>
        
        <div class="mt-4">
            <h4>Description</h4>
            <div class="bg-white p-4 rounded border">
                <p class="mb-0" style="white-space: pre-line;"><?php echo e($product['description']); ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-5">
        <div class="sidebar mb-4">
            <h2 class="text-primary mb-3">RM <?php echo number_format($product['price'], 2); ?></h2>
            <h3 class="mb-3"><?php echo e($product['title']); ?></h3>
            <div class="d-flex align-items-center gap-2 mb-4">
                <span class="badge bg-light text-primary py-2 px-3"><?php echo e($product['category_name']); ?></span>
                <span class="text-muted small">Posted on <?php echo date('M d, Y', strtotime($product['created_at'])); ?></span>
            </div>
            
            <div class="seller-card border-top pt-4">
                <h5>Seller Information</h5>
                <div class="d-flex align-items-center gap-3 mt-3">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <i data-lucide="user"></i>
                    </div>
                    <div>
                        <div class="fw-bold"><?php echo e($product['seller_name']); ?></div>
                        <div class="text-muted small">Student Member</div>
                    </div>
                </div>
                
                <div class="mt-4">
                    <?php if (isLoggedIn()): ?>
                        <div class="d-grid gap-3">
                            <a href="mailto:<?php echo e($product['seller_email']); ?>" class="btn btn-primary d-flex align-items-center justify-content-center gap-2">
                                <i data-lucide="mail" size="18"></i> Contact via Email
                            </a>
                            <?php if ($product['seller_phone']): ?>
                                <a href="tel:<?php echo e($product['seller_phone']); ?>" class="btn btn-outline-secondary d-flex align-items-center justify-content-center gap-2">
                                    <i data-lucide="phone" size="18"></i> Call Seller
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="alert alert-info mt-3 small mb-0">
                            <i data-lucide="info" size="14"></i> Verify items in person before payment. Always meet in secure campus locations.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            Please <a href="login.php">login</a> to view seller contact details.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <?php if (isLoggedIn() && $_SESSION['user_id'] === $product['user_id']): ?>
            <div class="alert alert-primary">
                <h6>You are the seller of this item</h6>
                <div class="d-flex gap-2 mt-2">
                    <a href="edit_product.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-primary">Edit Listing</a>
                    <a href="dashboard.php" class="btn btn-sm btn-outline-primary">View in Dashboard</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
