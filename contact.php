<?php
session_start();
require_once 'includes/db.php';

$success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : null;

    // التحقق من صحة البيانات
    if (empty($name)) {
        $errors['name'] = 'Name is required.';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'A valid email is required.';
    }
    
    if (empty($subject)) {
        $errors['subject'] = 'Subject is required.';
    }
    
    if (empty($message) || strlen($message) < 10) {
        $errors['message'] = 'Message must be at least 10 characters.';
    }

    if (empty($errors)) {
        $user_id = $_SESSION['user_id'] ?? null;
        
        // التحقق من صحة booking_id إذا كان موجوداً
        if ($booking_id !== null && $booking_id > 0) {
            $check_booking = $conn->prepare("SELECT id FROM bookings WHERE id = ?");
            $check_booking->bind_param("i", $booking_id);
            $check_booking->execute();
            $check_booking->store_result();
            
            if ($check_booking->num_rows === 0) {
                $booking_id = null; // تجاهل booking_id غير الصالح
            }
        } else {
            $booking_id = null; // ضبط booking_id كقيمة null إذا كانت غير صالحة
        }

        // إعداد الاستعلام مع التعامل مع booking_id كقيمة NULL إذا لزم الأمر
        $stmt = $conn->prepare("
            INSERT INTO contact_messages 
            (user_id, booking_id, name, email, subject, message, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        
        // ربط المعلمات مع تحديد نوع البيانات المناسب
        if ($booking_id === null) {
            $stmt->bind_param("iissss", $user_id, $booking_id, $name, $email, $subject, $message);
        } else {
            $stmt->bind_param("iissss", $user_id, $booking_id, $name, $email, $subject, $message);
        }
        
        if ($stmt->execute()) {
            $success = true;

            // إرسال البريد الإلكتروني إلى المسؤول
            $to = "support@carrental.com";
            $email_subject = "New Message: $subject";
            $email_message = "
                Customer Name: $name\n
                Email: $email\n
                Booking ID: " . ($booking_id ?: 'N/A') . "\n
                Message:\n$message
            ";

            // إرسال البريد مع التعامل مع الأخطاء
            try {
                mail($to, $email_subject, $email_message);
            } catch (Exception $e) {
                error_log("Failed to send email: " . $e->getMessage());
            }
        } else {
            $errors['database'] = 'An error occurred. Please try again later.';
            error_log("Database error: " . $stmt->error);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .contact-form {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        .contact-info-card {
            border-right: 3px solid #0d6efd;
        }
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <h2 class="text-center mb-4">
                    <i class="bi bi-headset me-2"></i>Contact Support Team
                </h2>
                
                <?php if ($success): ?>
                    <div class="alert alert-success text-center">
                        <i class="bi bi-check-circle-fill"></i>
                        Thank you! Your message has been sent successfully. We will contact you soon.
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($errors['database'])): ?>
                    <div class="alert alert-danger text-center">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <?= $errors['database'] ?>
                    </div>
                <?php endif; ?>
                
                <div class="contact-form">
                    <form method="POST" action="contact.php">
                        <?php if (isset($_SESSION['user_id']) && isset($_GET['booking_id']) && is_numeric($_GET['booking_id'])): ?>
                            <input type="hidden" name="booking_id" value="<?= htmlspecialchars($_GET['booking_id']) ?>">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name</label>
                                <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" 
                                    id="name" name="name" 
                                    value="<?= htmlspecialchars($_POST['name'] ?? ($_SESSION['user_name'] ?? '')) ?>"
                                    required>
                                <?php if (isset($errors['name'])): ?>
                                    <div class="invalid-feedback"><?= $errors['name'] ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                                    id="email" name="email" 
                                    value="<?= htmlspecialchars($_POST['email'] ?? ($_SESSION['user_email'] ?? '')) ?>"
                                    required>
                                <?php if (isset($errors['email'])): ?>
                                    <div class="invalid-feedback"><?= $errors['email'] ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="subject" class="form-label">Subject</label>
                            <select class="form-select <?= isset($errors['subject']) ? 'is-invalid' : '' ?>" 
                                    id="subject" name="subject" required>
                                <option value="">Choose a subject...</option>
                                <option value="Booking Inquiry" <?= ($_POST['subject'] ?? '') == 'Booking Inquiry' ? 'selected' : '' ?>>Booking Inquiry</option>
                                <option value="Technical Issue" <?= ($_POST['subject'] ?? '') == 'Technical Issue' ? 'selected' : '' ?>>Technical Issue</option>
                                <option value="Suggestion or Complaint" <?= ($_POST['subject'] ?? '') == 'Suggestion or Complaint' ? 'selected' : '' ?>>Suggestion or Complaint</option>
                                <option value="General Inquiry" <?= ($_POST['subject'] ?? '') == 'General Inquiry' ? 'selected' : '' ?>>General Inquiry</option>
                            </select>
                            <?php if (isset($errors['subject'])): ?>
                                <div class="invalid-feedback"><?= $errors['subject'] ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control <?= isset($errors['message']) ? 'is-invalid' : '' ?>" 
                                    id="message" name="message" rows="5" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                            <?php if (isset($errors['message'])): ?>
                                <div class="invalid-feedback"><?= $errors['message'] ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-primary px-4 py-2">
                                <i class="bi bi-send-fill me-2"></i>Send Message
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="col-lg-4 mt-5 mt-lg-0">
                <div class="contact-info-card p-4 h-100">
                    <h4 class="mb-4"><i class="bi bi-info-circle me-2"></i>Contact Info</h4>
                    
                    <div class="d-flex align-items-start mb-4">
                        <i class="bi bi-geo-alt-fill text-primary me-3 mt-1"></i>
                        <div>
                            <h5 class="mb-1">Address</h5>
                            <p class="text-muted mb-0">King Abdullah Street, Riyadh, Saudi Arabia</p>
                        </div>
                    </div>
                    
                    <div class="d-flex align-items-start mb-4">
                        <i class="bi bi-telephone-fill text-primary me-3 mt-1"></i>
                        <div>
                            <h5 class="mb-1">Phone</h5>
                            <p class="text-muted mb-0">+966 11 123 4567</p>
                            <p class="text-muted mb-0">Service available from 8 AM to 10 PM</p>
                        </div>
                    </div>
                    
                    <div class="d-flex align-items-start mb-4">
                        <i class="bi bi-envelope-fill text-primary me-3 mt-1"></i>
                        <div>
                            <h5 class="mb-1">Email</h5>
                            <p class="text-muted mb-0">info@carrental.com</p>
                            <p class="text-muted mb-0">support@carrental.com</p>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h5 class="mb-3"><i class="bi bi-clock-history me-2"></i>Working Hours</h5>
                    <ul class="list-unstyled text-muted">
                        <li class="mb-2">Sunday - Thursday: 8 AM - 10 PM</li>
                        <li class="mb-2">Friday: 4 PM - 10 PM</li>
                        <li>Saturday: Closed</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function initMap() {
            const location = { lat: 24.7136, lng: 46.6753 };
            const map = new google.maps.Map(document.getElementById("map"), {
                zoom: 15,
                center: location,
            });
            new google.maps.Marker({ position: location, map });
        }
    </script>
    <script src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY&callback=initMap" async defer></script>
</body>
</html>