<?php
require_once 'config/db.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $category_id = (int)$_POST['category_id'];
    $price = (float)$_POST['price'];
    $description = trim($_POST['description']);
    $user_id = $_SESSION['user_id'];

    if (empty($title) || empty($category_id) || $price <= 0 || empty($description)) {
        $error = "Please fill in all required fields accurately.";
    } else {
        // Handle image upload
        $image_path = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            // Stored in Amazon S3 on AWS, or uploads/ locally (see includes/storage.php)
            $result = storeUploadedImage($_FILES['image']);
            if (isset($result['error'])) {
                $error = $result['error'];
            } else {
                $image_path = $result['path'];
            }
        }

        if (empty($error)) {
            $stmt = $pdo->prepare("INSERT INTO products (user_id, category_id, title, description, price, image_path) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$user_id, $category_id, $title, $description, $price, $image_path])) {
                header("Location: dashboard.php?msg=posted");
                exit();
            } else {
                $error = "Database error. Please try again.";
            }
        }
    }
}

$pageTitle = "Post an Item";
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card p-4">
            <h2 class="mb-4">Post a New Item</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label for="title" class="form-label">Item Title*</label>
                        <input type="text" class="form-control" id="title" name="title" placeholder="e.g. Calculus Textbook, 5th Edition" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="price" class="form-label">Price (RM)*</label>
                        <div class="input-group">
                            <span class="input-group-text">RM</span>
                            <input type="number" step="0.01" class="form-control" id="price" name="price" required>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="category_id" class="form-label">Category*</label>
                    <select class="form-select" id="category_id" name="category_id" required>
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo e($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label">Detailed Description*</label>
                    <textarea class="form-control" id="description" name="description" rows="5" placeholder="Describe the item's condition, features, etc." required></textarea>
                </div>

                <div class="mb-4">
                    <label for="image" class="form-label">Item Image</label>
                    <input type="file" class="form-control" id="image" name="image" accept="image/*">
                    <div class="form-text">Optional but highly recommended. Max size 5MB.</div>
                </div>

                <hr>

                <div class="d-flex justify-content-between">
                    <a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary px-5">Publish Listing</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
