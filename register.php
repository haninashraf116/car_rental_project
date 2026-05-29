<?php
include 'includes/db.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $email    = strtolower(trim($_POST['email'])); 
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    $phone    = trim($_POST['phone']);
    $address  = trim($_POST['address']);
    $license  = trim($_POST['driver_license']);

    // Validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm)  || empty($phone)
                    || empty($address) || empty($license)) {
        $errors[] = "All fields are required.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }
    

    // Check if email already exists
    if (empty($errors)) {
        $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $checkEmail->bind_param("s", $email);
        $checkEmail->execute();
        $checkEmail->store_result();

        if ($checkEmail->num_rows > 0) {
            $errors[] = "This email is already registered.";
        }
    }

    // If no errors, insert into database
    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, phone, address, driver_license, password)
                                            VALUES(?, ?, ?, ?, ?, ?)");  
        $stmt->bind_param("ssssss", $name, $email, $phone, $address, $license, $hashedPassword);
        

        if ($stmt->execute()) {
            header("Location: login.php");
            exit();
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <title>Create Account</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter&display=swap" rel="stylesheet"/>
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
        <div class="col-lg-6 d-flex align-items-center justify-content-center" >
        <img 
                src="assets/images/car4.jpg" 
                class="img-fluid w-100 h-100 object-fit-contain"
                alt="Car rental image">
        </div>
        <div class="col-lg-6 form-padding d-flex flex-column justify-content-center">
            <h2 class="text-center text-muted mb-4 fs-3">Create an Account</h2>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php foreach ($errors as $error) echo "<div>$error</div>"; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>


            <form method="POST" action="">
                <div class="mb-3">
                    <input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" class="form-control rounded-pill form-control-lg" placeholder="Full Name" required/>
                </div>
                <div class="mb-3">
                    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" class="form-control rounded-pill form-control-lg" placeholder="Email Address" required/>
                </div>

                <div class="mb-3">
                    <input type="text" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" class="form-control rounded-pill form-control-lg" placeholder="Phone Number" required/>
                </div>
                <div class="mb-3">
                    <input type="text" name="address" value="<?= htmlspecialchars($_POST['address'] ?? '') ?>" class="form-control rounded-pill form-control-lg" placeholder="Address" required/>
                </div>
                <div class="mb-3">
                    <input type="text" name="driver_license" value="<?= htmlspecialchars($_POST['driver_license'] ?? '') ?>" class="form-control rounded-pill form-control-lg" placeholder="Driver License Number" required/>
                </div>

                <div class="mb-3">
                    <input type="password" name="password" class="form-control rounded-pill form-control-lg" placeholder="Password" required/>
                </div>
                <div class="mb-3">
                    <input type="password" name="confirm_password" class="form-control rounded-pill form-control-lg" placeholder="Repeat Password" required/>
                </div>
                <button type="submit" class="btn btn-custom rounded-pill w-100 py-2 mt-3" style="font-size: 1rem;">Register Account</button>
            </form>

            <p class="text-center text-primary mt-4" style="font-size: 0.95rem;">
                Already have an account? 
                <a href="login.php" class="text-decoration-underline fw-bold">Login</a>
            </p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
