<?php
require_once 'db.php';

// Get search parameters
$city = isset($_GET['city']) ? $_GET['city'] : '';
$service_type = isset($_GET['service_type']) ? $_GET['service_type'] : '';

try {
    // Build query based on parameters
    $query = "SELECT * FROM workshops WHERE is_active = 1";
    $params = [];
    
    if (!empty($city) && $city !== 'All Cities') {
        $query .= " AND city = ?";
        $params[] = $city;
    }
    
    if (!empty($service_type) && $service_type !== 'All Services') {
        $query .= " AND service_type LIKE ?";
        $params[] = "%$service_type%";
    }
    
    $query .= " ORDER BY rating DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $workshops = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Return JSON response
    header('Content-Type: application/json');
    echo json_encode($workshops);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>