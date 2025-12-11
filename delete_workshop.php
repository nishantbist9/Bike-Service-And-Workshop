<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Get workshop ID from URL
$workshop_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($workshop_id > 0) {
    try {
        // First delete related services
        $stmt = $pdo->prepare("DELETE FROM services WHERE workshop_id = ?");
        $stmt->execute([$workshop_id]);
        
        // Delete related bookings
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE workshop_id = ?");
        $stmt->execute([$workshop_id]);
        
        // Then delete the workshop
        $stmt = $pdo->prepare("DELETE FROM workshops WHERE id = ?");
        $stmt->execute([$workshop_id]);
        
        $_SESSION['success'] = "Workshop deleted successfully!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error deleting workshop: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = "Invalid workshop ID!";
}

header('Location: manage_workshops.php');
exit;
?>