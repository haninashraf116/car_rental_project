<?php
require_once __DIR__ . '/includes/db.php';

session_start();
if (session_status() !== PHP_SESSION_ACTIVE) {
    die("Session is not active!");
}

if ($_SESSION['user_role'] !== 'admin') {
    header("Location: access-denied.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $brand = trim($_POST['brand']);
    $model = trim($_POST['model']);
    $year = (int)$_POST['year'];
    $color = trim($_POST['color']);
    $seats = (int)$_POST['seats'];
    $transmission = $_POST['transmission'];
    $fuel_type = $_POST['fuel_type'];
    $price_per_day = (float)$_POST['price_per_day'];
    $description = trim($_POST['description']);
    $status = $_POST['status'];

    // Image upload handling
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/cars/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $image = $target_dir . uniqid() . '_' . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $image);
    }

    $stmt = $conn->prepare("INSERT INTO cars (name, brand, model, year, color, seats, transmission, fuel_type, price_per_day, description, status, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssisisssdss", $name, $brand, $model, $year, $color, $seats, $transmission, $fuel_type, $price_per_day, $description, $status, $image);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Car added successfully!";
        header("Location: manage_cars.php");
        exit();
    } else {
        $error = "Error adding car: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Car</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<?php
        if (isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin') {
            include 'includes/admin_navbar.php'; 
        } else {
            include 'includes/navbar.php';
        }        
        ?>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="bi bi-car-front"></i> Add New Car</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data" id="addCarForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Car Name*</label>
                                        <input type="text" class="form-control" name="name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Brand*</label>
                                        <input type="text" class="form-control" name="brand" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Model*</label>
                                        <input type="text" class="form-control" name="model" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Year*</label>
                                        <input type="number" class="form-control" name="year" min="1900" max="<?= date('Y')+1 ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Color*</label>
                                        <input type="text" class="form-control" name="color" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Seats*</label>
                                        <input type="number" class="form-control" name="seats" min="1" max="20" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Transmission*</label>
                                        <select class="form-select" name="transmission" required>
                                            <option value="manual">Manual</option>
                                            <option value="automatic">Automatic</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Fuel Type*</label>
                                        <select class="form-select" name="fuel_type" required>
                                            <option value="gasoline">Gasoline</option>
                                            <option value="diesel">Diesel</option>
                                            <option value="electric">Electric</option>
                                            <option value="hybrid">Hybrid</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Price Per Day ($)*</label>
                                        <input type="number" class="form-control" name="price_per_day" step="0.01" min="0" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Status*</label>
                                        <select class="form-select" name="status" required>
                                            <option value="available">Available</option>
                                            <option value="unavailable">Unavailable</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Car Image</label>
                                <input type="file" class="form-control" name="image" accept="image/*" id="carImage">
                                <div class="form-text">Recommended size: 800x600px</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3"></textarea>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save"></i> Save Car
                                </button>
                                <a href="manage_cars.php" class="btn btn-secondary">
                                    <i class="bi bi-x-circle"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image preview
        document.getElementById('carImage').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('imagePreview');
                    if (!preview) {
                        const div = document.createElement('div');
                        div.id = 'imagePreview';
                        div.className = 'mt-2 text-center';
                        div.innerHTML = `<img src="${e.target.result}" class="img-thumbnail" style="max-height: 150px;">`;
                        document.querySelector('input[name="image"]').after(div);
                    } else {
                        preview.innerHTML = `<img src="${e.target.result}" class="img-thumbnail" style="max-height: 150px;">`;
                    }
                }
                reader.readAsDataURL(file);
            }
        });

        // Form validation
        document.getElementById('addCarForm').addEventListener('submit', function(e) {
            const price = document.querySelector('input[name="price_per_day"]').value;
            if (price <= 0) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Price',
                    text: 'Price per day must be greater than 0',
                });
            }
        });
    </script>
</body>
</html>