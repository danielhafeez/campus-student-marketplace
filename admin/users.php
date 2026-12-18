<?php
require_once '../config/db.php';

if (!isAdmin()) {
    header("Location: login.php");
    exit();
}

$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users | Admin Console</title>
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
                    <li class="nav-item"><a class="nav-link active py-3 px-4 d-flex align-items-center gap-2" href="users.php"><i data-lucide="users" size="18"></i> Manage Students</a></li>
                    <li class="nav-item"><a class="nav-link py-3 px-4 d-flex align-items-center gap-2" href="products.php"><i data-lucide="shopping-cart" size="18"></i> All Listings</a></li>
                    <li class="nav-item mt-4"><a class="nav-link text-danger py-3 px-4 d-flex align-items-center gap-2" href="logout.php"><i data-lucide="log-out" size="18"></i> Logout</a></li>
                </ul>
            </div>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Students</li>
                    </ol>
                </nav>

                <h1 class="h2 mb-4">Student Management</h1>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">Full Name</th>
                                        <th>Student ID</th>
                                        <th>Email</th>
                                        <th>Registered</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td class="ps-4 fw-bold"><?php echo e($user['full_name']); ?></td>
                                            <td><code><?php echo e($user['university_id']); ?></code></td>
                                            <td><?php echo e($user['email']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                            <td class="text-end pe-4">
                                                <button class="btn btn-sm btn-outline-secondary" disabled>Edit</button>
                                                <a href="delete_user.php?id=<?php echo $user['id']; ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirm('Permanently delete this user and all their listings?')">Delete</a>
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
