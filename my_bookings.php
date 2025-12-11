<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$error = '';
$success = '';

// Handle booking cancellation
if (isset($_POST['cancel_booking'])) {
    $booking_id = $_POST['booking_id'];
    try {
        // Verify booking belongs to user before cancelling
        $stmt = $pdo->prepare("UPDATE bookings SET status='cancelled' 
                               WHERE id=? AND user_id=? AND status='pending'");
        $result = $stmt->execute([$booking_id, $user_id]);
        
        if ($result && $stmt->rowCount() > 0) {
            $success = "Booking cancelled successfully!";
        } else {
            $error = "Unable to cancel booking. It may have already been processed.";
        }
    } catch (PDOException $e) {
        $error = "Error cancelling booking: " . $e->getMessage();
    }
}

// Fetch all user's bookings with workshop details
try {
    $stmt = $pdo->prepare("
        SELECT 
            b.id,
            b.service_type,
            b.booking_date,
            b.booking_time,
            b.bike_model,
            b.bike_number,
            b.bike_brand,
            b.problem_description,
            b.notes,
            b.estimated_cost,
            b.status,
            b.created_at,
            w.name as workshop_name,
            w.city,
            w.contact,
            w.email as workshop_email,
            w.address
        FROM bookings b
        LEFT JOIN workshops w ON b.workshop_id = w.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Debug: Check if query returned results
    $total_bookings = count($bookings);
    
} catch (PDOException $e) {
    $error = "Error fetching bookings: " . $e->getMessage();
    $bookings = [];
    $total_bookings = 0;
}

// Count bookings by status
$pending_count = 0;
$confirmed_count = 0;
$completed_count = 0;
$cancelled_count = 0;

foreach ($bookings as $booking) {
    switch ($booking['status']) {
        case 'pending':
            $pending_count++;
            break;
        case 'confirmed':
            $confirmed_count++;
            break;
        case 'completed':
            $completed_count++;
            break;
        case 'cancelled':
            $cancelled_count++;
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Nepal Bike Service</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, sans-serif;
        }
        
        body {
            background: #f5f6fa;
            min-height: 100vh;
        }
        
        .navbar {
            background: #2c3e50;
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
        }
        
        .navbar .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar .brand {
            color: #ff3b3f;
            font-size: 24px;
            font-weight: 800;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .navbar .nav-links a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
            padding: 8px 15px;
            border-radius: 5px;
            transition: 0.3s;
        }
        
        .navbar .nav-links a:hover {
            background: #ff3b3f;
        }
        
        .container {
            max-width: 1200px;
            margin: 100px auto 40px;
            padding: 0 20px;
        }
        
        .header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .header h1 i {
            color: #ff3b3f;
            margin-right: 10px;
        }
        
        .header p {
            color: #666;
            font-size: 16px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-card .number {
            font-size: 36px;
            font-weight: 800;
            color: #2c3e50;
        }
        
        .stat-card.total .number { color: #667eea; }
        .stat-card.pending .number { color: #ffa751; }
        .stat-card.confirmed .number { color: #4facfe; }
        .stat-card.completed .number { color: #56ab2f; }
        .stat-card.cancelled .number { color: #e74c3c; }
        
        .bookings-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .bookings-section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 24px;
        }
        
        .booking-card {
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .booking-card:hover {
            border-color: #ff3b3f;
            box-shadow: 0 5px 15px rgba(255, 59, 63, 0.1);
        }
        
        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .booking-id {
            font-size: 20px;
            font-weight: 700;
            color: #2c3e50;
        }
        
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-confirmed {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .badge-completed {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        .booking-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .detail-item {
            display: flex;
            align-items: start;
            gap: 10px;
        }
        
        .detail-item i {
            color: #ff3b3f;
            margin-top: 3px;
            font-size: 16px;
        }
        
        .detail-item div h4 {
            font-size: 12px;
            color: #666;
            margin-bottom: 3px;
        }
        
        .detail-item div p {
            font-size: 14px;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .booking-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e0e0e0;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-cancel {
            background: #e74c3c;
            color: white;
        }
        
        .btn-cancel:hover {
            background: #c0392b;
        }
        
        .btn-disabled {
            background: #ccc;
            color: #666;
            cursor: not-allowed;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-state i {
            font-size: 80px;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            color: #7f8c8d;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #95a5a6;
            margin-bottom: 20px;
        }
        
        .btn-primary {
            background: #ff3b3f;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .btn-primary:hover {
            background: #e63339;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #c82333;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .debug-info {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .booking-details {
                grid-template-columns: 1fr;
            }
            
            .navbar .nav-links {
                display: none;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="user_dashboard.php" class="brand">
                <i class="fas fa-motorcycle"></i>
                Nepal Bike Service
            </a>
            <div class="nav-links">
                <a href="user_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="book_service.php"><i class="fas fa-plus"></i> Book Service</a>
                <a href="browse_workshops.php"><i class="fas fa-search"></i> Browse</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-calendar-check"></i> My Bookings</h1>
            <p>View and manage all your service bookings</p>
        </div>
        
        <!-- Debug Info (Remove after fixing) -->
        <div class="debug-info">
            <strong>Debug Info:</strong> User ID: <?php echo $user_id; ?> | 
            Total Bookings Found: <?php echo $total_bookings; ?> | 
            User: <?php echo htmlspecialchars($user_name); ?>
        </div>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>
        
        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card total">
                <h3>Total Bookings</h3>
                <div class="number"><?php echo $total_bookings; ?></div>
            </div>
            <div class="stat-card pending">
                <h3>Pending</h3>
                <div class="number"><?php echo $pending_count; ?></div>
            </div>
            <div class="stat-card confirmed">
                <h3>Confirmed</h3>
                <div class="number"><?php echo $confirmed_count; ?></div>
            </div>
            <div class="stat-card completed">
                <h3>Completed</h3>
                <div class="number"><?php echo $completed_count; ?></div>
            </div>
            <div class="stat-card cancelled">
                <h3>Cancelled</h3>
                <div class="number"><?php echo $cancelled_count; ?></div>
            </div>
        </div>
        
        <!-- Bookings List -->
        <div class="bookings-section">
            <h2>All Bookings (<?php echo $total_bookings; ?>)</h2>
            
            <?php if ($total_bookings > 0): ?>
                <?php foreach ($bookings as $booking): ?>
                    <div class="booking-card">
                        <div class="booking-header">
                            <div class="booking-id">
                                Booking #<?php echo $booking['id']; ?>
                            </div>
                            <span class="badge badge-<?php echo strtolower($booking['status']); ?>">
                                <?php echo ucfirst($booking['status']); ?>
                            </span>
                        </div>
                        
                        <div class="booking-details">
                            <div class="detail-item">
                                <i class="fas fa-store"></i>
                                <div>
                                    <h4>Workshop</h4>
                                    <p><?php echo htmlspecialchars($booking['workshop_name'] ?? 'N/A'); ?></p>
                                    <p style="font-size: 12px; font-weight: 400; color: #666;">
                                        <i class="fas fa-map-marker-alt"></i> 
                                        <?php echo htmlspecialchars($booking['city'] ?? 'N/A'); ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="detail-item">
                                <i class="fas fa-wrench"></i>
                                <div>
                                    <h4>Service Type</h4>
                                    <p><?php echo htmlspecialchars($booking['service_type'] ?? 'N/A'); ?></p>
                                </div>
                            </div>
                            
                            <div class="detail-item">
                                <i class="fas fa-calendar"></i>
                                <div>
                                    <h4>Date & Time</h4>
                                    <p>
                                        <?php 
                                        if ($booking['booking_date']) {
                                            echo date('M d, Y', strtotime($booking['booking_date']));
                                            if ($booking['booking_time']) {
                                                echo ' at ' . date('h:i A', strtotime($booking['booking_time']));
                                            }
                                        } else {
                                            echo 'Not scheduled';
                                        }
                                        ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="detail-item">
                                <i class="fas fa-motorcycle"></i>
                                <div>
                                    <h4>Bike Details</h4>
                                    <p><?php echo htmlspecialchars($booking['bike_brand'] ?? ''); ?> 
                                       <?php echo htmlspecialchars($booking['bike_model'] ?? ''); ?></p>
                                    <p style="font-size: 12px; font-weight: 400; color: #666;">
                                        <?php echo htmlspecialchars($booking['bike_number'] ?? 'N/A'); ?>
                                    </p>
                                </div>
                            </div>
                            
                            <?php if ($booking['estimated_cost']): ?>
                            <div class="detail-item">
                                <i class="fas fa-tag"></i>
                                <div>
                                    <h4>Estimated Cost</h4>
                                    <p>NPR <?php echo number_format($booking['estimated_cost'], 2); ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="detail-item">
                                <i class="fas fa-clock"></i>
                                <div>
                                    <h4>Booked On</h4>
                                    <p><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($booking['problem_description']): ?>
                        <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e0e0e0;">
                            <h4 style="font-size: 12px; color: #666; margin-bottom: 5px;">Problem Description:</h4>
                            <p style="font-size: 14px; color: #2c3e50;">
                                <?php echo htmlspecialchars($booking['problem_description']); ?>
                            </p>
                        </div>
                        <?php endif; ?>
                        
                        <div class="booking-actions">
                            <?php if ($booking['status'] === 'pending'): ?>
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Are you sure you want to cancel this booking?')">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                    <button type="submit" name="cancel_booking" class="btn btn-cancel">
                                        <i class="fas fa-times"></i> Cancel Booking
                                    </button>
                                </form>
                            <?php else: ?>
                                <button class="btn btn-disabled" disabled>
                                    <?php echo ucfirst($booking['status']); ?>
                                </button>
                            <?php endif; ?>
                            
                            <?php if ($booking['contact']): ?>
                            <a href="tel:<?php echo $booking['contact']; ?>" class="btn btn-primary">
                                <i class="fas fa-phone"></i> Call Workshop
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h3>No Bookings Yet</h3>
                    <p>You haven't made any service bookings yet. Start by booking a service for your bike!</p>
                    <a href="book_service.php" class="btn-primary">
                        <i class="fas fa-plus-circle"></i> Book Your First Service
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 500);
            });
        }, 5000);
    </script>
</body>
</html>