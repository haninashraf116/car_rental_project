<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

if (isset($required_role) && $_SESSION['user_role'] !== $required_role) {
    header("Location: ../access-denied.php");
    exit();
}
?>