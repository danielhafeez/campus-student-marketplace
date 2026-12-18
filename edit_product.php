<?php
require_once 'config/db.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Verify ownership
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);
$product = $stmt->fetch();

if (!$product) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $category_id = (int)$_POST['category_id'];
    $price = (float)$_POST['price'];
    $description = trim($_POST['description']);
    $status = $_POST['status'];

    if (empty($title) || empty($category_id) || $price <= 0 || empty($description)) {
        $error = "Please fill in all required fields accurately.";
    } else {
        if (!in_array($status, ['active', 'sold'], true)) {
            $status = 'active';
        }
        $old_image = $product['image_path'];
        $image_path = $old_image;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $result = storeUploadedImage($_FILES['image']);
            if (isset($result['error'])) {
                $error = $result['error'];
            } else {
                $image_path = $result['path'];
            }
        }

        if (empty($error)) {
            $stmt = $pdo->prepare("UPDATE products SET title = ?, category_id = ?, price = ?, description = ?, status = ?, image_path = ? WHERE id = ? AND user_id = ?");
            if ($stmt->execute([$title, $category_id, $price, $description, $status, $image_path, $id, $user_id])) {
                if ($image_path !== $old_image) {
                    deleteStoredImage($old_image);
                }
                header("Location: dashboard.php?msg=updated");
                exit();
            } else {
                $error = "Database error. Please try again.";
            }
        }
    }
}

$pageTitle = "Edit Item";
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card p-4">
            <h2 class="mb-4">Edit Listing</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label for="title" class="form-label">Item Title*</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo e($product['title']); ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="price" class="form-label">Price (RM)*</label>
                        <div class="input-group">
                            <span class="input-group-text">RM</span>
                            <input type="number" step="0.01" class="form-control" id="price" name="price" value="<?php echo e($product['price']); ?>" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="category_id" class="form-label">Category*</label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $product['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="active" <?php echo $product['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="sold" <?php echo $product['status'] === 'sold' ? 'selected' : ''; ?>>Sold</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Detailed Description*</label>
                    <textarea class="form-control" id="description" name="description" rows="5" required><?php echo e($product['description']); ?></textarea>
                </div>

                <div class="mb-4">
                    <label for="image" class="form-label">Change Image (Optional)</label>
                    <input type="file" class="form-control" id="image" name="image" accept="image/*">
                    <?php if ($product['image_path']): ?>
                        <div class="mt-2 small text-muted">Current image: <?php echo basename($product['image_path']); ?></div>
                    <?php endif; ?>
                </div>

                <hr>

                <div class="d-flex justify-content-between">
                    <a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary px-5">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
