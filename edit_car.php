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

$car_id = $_GET['id'] ?? 0;
$car = $conn->query("SELECT * FROM cars WHERE id = $car_id")->fetch_assoc();

if (!$car) {
    $_SESSION['error'] = "Car not found!";
    header("Location: manage_cars.php");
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
    $image = $car['image'];

    // Handle new image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // Delete old image if exists
        if (!empty($car['image']) && file_exists($car['image'])) {
            unlink($car['image']);
        }
        
        $target_dir = "uploads/cars/";
        $image = $target_dir . uniqid() . '_' . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $image);
    }

    $stmt = $conn->prepare("UPDATE cars SET name=?, brand=?, model=?, year=?, color=?, seats=?, transmission=?, fuel_type=?, price_per_day=?, description=?, status=?, image=? WHERE id=?");
    $stmt->bind_param("sssisisssdssi", $name, $brand, $model, $year, $color, $seats, $transmission, $fuel_type, $price_per_day, $description, $status, $image, $car_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Car updated successfully!";
        header("Location: manage_cars.php");
        exit();
    } else {
        $error = "Error updating car: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Car</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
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
                    <div class="card-header bg-warning text-white">
                        <h4 class="mb-0"><i class="bi bi-pencil-square"></i> Edit Car</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data" id="editCarForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Car Name*</label>
                                        <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($car['name']) ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Brand*</label>
                                        <input type="text" class="form-control" name="brand" value="<?= htmlspecialchars($car['brand']) ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Model*</label>
                                        <input type="text" class="form-control" name="model" value="<?= htmlspecialchars($car['model']) ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Year*</label>
                                        <input type="number" class="form-control" name="year" value="<?= $car['year'] ?>" min="1900" max="<?= date('Y')+1 ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Color*</label>
                                        <input type="text" class="form-control" name="color" value="<?= htmlspecialchars($car['color']) ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Seats*</label>
                                        <input type="number" class="form-control" name="seats" value="<?= $car['seats'] ?>" min="1" max="20" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Transmission*</label>
                                        <select class="form-select" name="transmission" required>
                                            <option value="manual" <?= $car['transmission'] === 'manual' ? 'selected' : '' ?>>Manual</option>
                                            <option value="automatic" <?= $car['transmission'] === 'automatic' ? 'selected' : '' ?>>Automatic</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Fuel Type*</label>
                                        <select class="form-select" name="fuel_type" required>
                                            <option value="gasoline" <?= $car['fuel_type'] === 'gasoline' ? 'selected' : '' ?>>Gasoline</option>
                                            <option value="diesel" <?= $car['fuel_type'] === 'diesel' ? 'selected' : '' ?>>Diesel</option>
                                            <option value="electric" <?= $car['fuel_type'] === 'electric' ? 'selected' : '' ?>>Electric</option>
                                            <option value="hybrid" <?= $car['fuel_type'] === 'hybrid' ? 'selected' : '' ?>>Hybrid</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Price Per Day ($)*</label>
                                        <input type="number" class="form-control" name="price_per_day" value="<?= $car['price_per_day'] ?>" step="0.01" min="0" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Status*</label>
                                        <select class="form-select" name="status" required>
                                            <option value="available" <?= $car['status'] === 'available' ? 'selected' : '' ?>>Available</option>
                                            <option value="unavailable" <?= $car['status'] === 'unavailable' ? 'selected' : '' ?>>Unavailable</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Car Image</label>
                                <input type="file" class="form-control" name="image" accept="image/*" id="carImage">
                                <?php if (!empty($car['image'])): ?>
                                    <div class="mt-2 text-center" id="imagePreview">
                                        <img src="<?= $car['image'] ?>" class="img-thumbnail" style="max-height: 150px;">
                                        <div class="form-text">Current image</div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($car['description']) ?></textarea>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-warning text-white">
                                    <i class="bi bi-save"></i> Update Car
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
        // Image preview for new upload
        document.getElementById('carImage').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    let preview = document.getElementById('imagePreview');
                    if (!preview) {
                        preview = document.createElement('div');
                        preview.id = 'imagePreview';
                        preview.className = 'mt-2 text-center';
                        document.querySelector('input[name="image"]').after(preview);
                    }
                    preview.innerHTML = `
                        <img src="${e.target.result}" class="img-thumbnail" style="max-height: 150px;">
                        <div class="form-text">New image preview</div>
                    `;
                }
                reader.readAsDataURL(file);
            }
        });

        // Price validation
        document.getElementById('editCarForm').addEventListener('submit', function(e) {
            const price = document.querySelector('input[name="price_per_day"]').value;
            if (price <= 0) {
                e.preventDefault();
                alert('Price per day must be greater than 0');
            }
        });
    </script>
</body>
</html>