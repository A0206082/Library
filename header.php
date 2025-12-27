<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle : 'Library Management System'; ?></title>
    <?php 
    // Get base path dynamically
    $scriptPath = dirname($_SERVER['SCRIPT_NAME']);
    
    // Get root path (for CSS and base navigation)
    $rootPath = $scriptPath;
    if (strpos($rootPath, '/admin') !== false) {
        $rootPath = dirname($rootPath);
    }
    if ($rootPath === '/' || $rootPath === '\\') {
        $rootPath = '/library';
    }
    $rootPath = rtrim($rootPath, '/') . '/';
    
    // Base path for links (always use root, not subdirectories)
    $basePath = $rootPath;
    ?>
    <link rel="stylesheet" href="<?php echo $rootPath; ?>style.css">
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const menuToggle = document.getElementById('menuToggle');
            const dropdownContent = document.getElementById('dropdownContent');
            const adminSubmenu = document.getElementById('adminSubmenu');
            const adminToggle = document.getElementById('adminToggle');
            
            if (menuToggle && dropdownContent) {
                menuToggle.addEventListener('click', function(e) {
                    e.stopPropagation();
                    dropdownContent.classList.toggle('show');
                    menuToggle.classList.toggle('active');
                });
                
                // Close dropdown when clicking outside
                document.addEventListener('click', function(e) {
                    if (!menuToggle.contains(e.target) && !dropdownContent.contains(e.target)) {
                        dropdownContent.classList.remove('show');
                        menuToggle.classList.remove('active');
                    }
                });
            }
            
            // Admin submenu toggle
            if (adminToggle && adminSubmenu) {
                adminToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    adminSubmenu.classList.toggle('show');
                    adminToggle.classList.toggle('active');
                });
            }
        });
    </script>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-left">
                <div class="dropdown-menu">
                    <button class="dropdown-toggle" id="menuToggle" aria-label="Toggle menu">
                        <span class="hamburger-icon">
                            <span></span>
                            <span></span>
                            <span></span>
                        </span>
                        <span class="menu-text">Menu</span>
                    </button>
                    <ul class="dropdown-content" id="dropdownContent">
                        <?php if (isLoggedIn()): ?>
                            <li><a href="<?php echo $basePath; ?>index.php"><span class="menu-icon">🏠</span> Home</a></li>
                            <li><a href="<?php echo $basePath; ?>books.php"><span class="menu-icon">📚</span> Browse Books</a></li>
                            <li><a href="<?php echo $basePath; ?>my-books.php"><span class="menu-icon">📖</span> My Books</a></li>
                            <?php if (isAdmin()): ?>
                                <li class="dropdown-divider"></li>
                                <li class="dropdown-submenu">
                                    <a href="#" id="adminToggle" class="submenu-toggle">
                                        <span class="menu-icon">⚙️</span> Admin
                                        <span class="submenu-arrow">▼</span>
                                    </a>
                                    <ul class="dropdown-submenu-content" id="adminSubmenu">
                                        <li><a href="<?php echo $basePath; ?>admin/dashboard.php"><span class="menu-icon">📊</span> Dashboard</a></li>
                                        <li><a href="<?php echo $basePath; ?>admin/books.php"><span class="menu-icon">📚</span> Manage Books</a></li>
                                        <li><a href="<?php echo $basePath; ?>admin/users.php"><span class="menu-icon">👥</span> Manage Users</a></li>
                                        <li><a href="<?php echo $basePath; ?>admin/borrowings.php"><span class="menu-icon">📖</span> Manage Borrowings</a></li>
                                        <li><a href="<?php echo $basePath; ?>admin/logs.php"><span class="menu-icon">📋</span> Activity Logs</a></li>
                                    </ul>
                                </li>
                            <?php endif; ?>
                            <li class="dropdown-divider"></li>
                            <li><a href="<?php echo $basePath; ?>logout.php"><span class="menu-icon">🚪</span> Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a></li>
                        <?php else: ?>
                            <li><a href="<?php echo $basePath; ?>index.php"><span class="menu-icon">🏠</span> Home</a></li>
                            <li><a href="<?php echo $basePath; ?>login.php"><span class="menu-icon">🔐</span> Login</a></li>
                            <li><a href="<?php echo $basePath; ?>register.php"><span class="menu-icon">✍️</span> Register</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <div class="nav-brand">
                <a href="<?php echo $basePath; ?>index.php">📚 Library Management</a>
            </div>
            <div class="nav-right">
                <?php if (isLoggedIn()): ?>
                    <span class="user-greeting">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <main class="container main-content">


