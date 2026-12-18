<nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
             <img src="img/logo.svg" alt="UKLynk Logo" class="brand-logo">
            <span>UKLynk</span>
            <span class="badge-network">Internal Network</span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item">
                    <a class="nav-link fw-semibold px-3" href="index.php">Browse</a>
                </li>
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item px-3">
                        <a class="nav-link fw-semibold" href="dashboard.php">My Listings</a>
                    </li>
                    <li class="nav-item dropdown ms-lg-3">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 bg-light px-3 py-2 rounded-pill" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i data-lucide="user" size="18"></i> <span class="fw-medium"><?php echo e($_SESSION['user_name']); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-3">
                            <li class="dropdown-header">Student Account</li>
                            <li><a class="dropdown-item py-2" href="dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item py-2" href="add_product.php">Post an Item</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                <?php elseif (isAdmin()): ?>
                    <li class="nav-item dropdown ms-lg-3">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 bg-dark text-white px-3 py-2 rounded-pill" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                            <i data-lucide="shield-check" size="18"></i> Admin Panel
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg mt-3">
                            <li><a class="dropdown-item py-2" href="admin/dashboard.php">Admin Console</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="admin/logout.php">Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item ms-lg-3">
                        <a class="nav-link fw-semibold px-3" href="login.php">Login</a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-primary btn-sm px-4" href="register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
