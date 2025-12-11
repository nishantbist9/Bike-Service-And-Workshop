<?php
session_start();
require_once 'db.php';

echo "<h2>Booking Debug Information</h2>";

// Check session
echo "<h3>1. Session Check</h3>";
echo "Logged in: " . (isset($_SESSION['user_id']) ? "Yes" : "No") . "<br>";
if (isset($_SESSION['user_id'])) {
    echo "User ID: " . $_SESSION['user_id'] . "<br>";
    echo "User Name: " . $_SESSION['user_name'] . "<br>";
    echo "User Role: " . $_SESSION['user_role'] . "<br>";
}

// Check all bookings
echo "<h3>2. All Bookings in Database</h3>";
try {
    $stmt = $pdo->query("SELECT * FROM bookings");
    $all_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Total bookings in database: " . count($all_bookings) . "<br>";
    echo "<pre>";
    print_r($all_bookings);
    echo "</pre>";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}

// Check user's bookings
if (isset($_SESSION['user_id'])) {
    echo "<h3>3. Your Bookings</h3>";
    try {
        $stmt = $pdo->prepare("SELECT * FROM bookings WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Your bookings: " . count($user_bookings) . "<br>";
        echo "<pre>";
        print_r($user_bookings);
        echo "</pre>";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}

// Check users
echo "<h3>4. All Users</h3>";
try {
    $stmt = $pdo->query("SELECT id, name, email, role FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<pre>";
    print_r($users);
    echo "</pre>";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>