<?php session_start(); ?>
<!DOCTYPE html>
<html>
<head>
    <title>Access Denied</title>
</head>
<body>
    <h1>Access Denied</h1>
    <p>You don't have permission to access this page.</p>
    <?php if(isset($_SESSION['user_role'])): ?>
        <a href="<?php echo $_SESSION['user_role'] === 'admin' ? 'admin/dashboard.php' : 'customer/dashboard.php' ?>">
            Go to your dashboard
        </a>
    <?php endif; ?>
</body>
</html>