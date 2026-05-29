<?php
include __DIR__ . '/includes/db.php';
session_start();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(trim($_POST['email']));
    $password = $_POST['password'];

    // Validation
    if (empty($email) || empty($password)) {
        $errors[] = "Both fields are required.";
    }

    // Check if email exists
    if (empty($errors)) {
        $checkUser = $conn->prepare("SELECT id, password, role FROM users WHERE email = ?");
        $checkUser->bind_param("s", $email);
        $checkUser->execute();
        $checkUser->store_result();

        if ($checkUser->num_rows > 0) {
            $checkUser->bind_result($id, $hashedPassword, $role);
            $checkUser->fetch();

            // Verify password
            if (password_verify($password, $hashedPassword)) {
                
                // Generate a new session ID to prevent session fixation
                session_regenerate_id(true);
                $_SESSION['user_id'] = $id;
                $_SESSION['user_role'] = $role;
                
                // Redirect based on role
                if ($role === 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: customer_dashboard.php");
                }
                exit();
            } else {
                $errors[] = "Incorrect password.";
            }
        } else {
            $errors[] = "This email is not registered.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter&display=swap" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #2f57d1;
            min-height: 100vh;
        }
        .form-control:focus {
            box-shadow: 0 0 0 0.2rem rgba(47, 87, 209, 0.25);
            border-color: #2f57d1;
        }
        .btn-custom {
            background-color: #2f57d1;
            color: white;
        }
        .btn-custom:hover {
            background-color: #2f57d1;
            color: white;
        }
        .form-container {
            max-width: 900px;
            width: 95%;
        }
        .form-padding {
            padding: 2rem;
        }
        .form-control-lg {
            padding: 0.7rem 1.3rem;
            font-size: 1rem;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-4">
<div class="container bg-white rounded shadow-lg overflow-hidden form-container">
    <div class="row g-0">
        <div class="col-lg-6 d-flex align-items-center justify-content-center">
        <img 
                src="assets/images/car6.png" 
                class="img-fluid w-100 h-100 object-fit-contain"
                alt="Car rental image">
        </div>
        <div class="col-lg-6 form-padding d-flex flex-column justify-content-center">
            <h2 class="text-center text-muted mb-4 fs-3">Login</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php foreach ($errors as $error) echo "<div><i class='bi bi-exclamation-circle-fill'></i> " . htmlspecialchars($error) . "</div>"; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" class="form-control rounded-pill form-control-lg" placeholder="Email Address" required/>
                </div>
                <div class="mb-3">
                    <input type="password" name="password" class="form-control rounded-pill form-control-lg" placeholder="Password" required/>
                </div>
                <button type="submit" class="btn btn-custom rounded-pill w-100 py-2 mt-3" style="font-size: 1rem;">Login</button>
            </form>

            <p class="text-center text-primary mt-4" style="font-size: 0.95rem;">
                Don't have an account? 
                <a href="register.php" class="text-decoration-underline fw-bold">Create one</a>
            </p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
