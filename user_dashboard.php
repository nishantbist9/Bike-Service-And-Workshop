<?php
session_start();
require_once 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'user') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Fetch user's bookings
try {
    $stmt = $pdo->prepare("SELECT b.*, w.name as workshop_name, w.city, w.contact 
                           FROM bookings b 
                           LEFT JOIN workshops w ON b.workshop_id = w.id 
                           WHERE b.user_id = ? 
                           ORDER BY b.created_at DESC 
                           LIMIT 10");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Fetch statistics
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_bookings = $stmt->fetch()['total'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as pending FROM bookings WHERE user_id = ? AND status='pending'");
    $stmt->execute([$user_id]);
    $pending_bookings = $stmt->fetch()['pending'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as completed FROM bookings WHERE user_id = ? AND status='completed'");
    $stmt->execute([$user_id]);
    $completed_bookings = $stmt->fetch()['completed'];
    
    // Fetch available workshops count
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM workshops");
    $total_workshops = $stmt->fetch()['total'];
    
} catch (PDOException $e) {
    $error = "Error fetching data: " . $e->getMessage();
    $bookings = [];
    $total_bookings = 0;
    $pending_bookings = 0;
    $completed_bookings = 0;
    $total_workshops = 0;
}

// Handle booking cancellation
if (isset($_POST['cancel_booking'])) {
    $booking_id = $_POST['booking_id'];
    try {
        $stmt = $pdo->prepare("UPDATE bookings SET status='cancelled' WHERE id=? AND user_id=?");
        $stmt->execute([$booking_id, $user_id]);
        header("Location: user_dashboard.php");
        exit;
    } catch (PDOException $e) {
        $error = "Error cancelling booking";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Nepal Bike Service</title>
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
            color: #2c3e50;
        }
        
        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 260px;
            background: #2c3e50;
            padding: 20px;
            overflow-y: auto;
            z-index: 100;
            transition: all 0.3s;
        }
        
        .sidebar .brand {
            color: #ff3b3f;
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 40px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .sidebar nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #ecf0f1;
            text-decoration: none;
            padding: 15px 20px;
            margin-bottom: 10px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .sidebar nav a:hover,
        .sidebar nav a.active {
            background: #ff3b3f;
            color: white;
        }
        
        .sidebar nav a i {
            font-size: 18px;
            width: 20px;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        /* Header */
        .header {
            background: white;
            padding: 25px 35px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 32px;
        }
        
        .header h1 i {
            color: #ff3b3f;
            margin-right: 10px;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-info span {
            font-weight: 600;
            color: #666;
        }
        
        .btn {
            padding: 12px 24px;
            background: #ff3b3f;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: background 0.3s;
            display: inline-block;
        }
        
        .btn:hover {
            background: #e63339;
        }
        
        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 35px;
        }
        
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: rgba(255, 59, 63, 0.1);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }
        
        .stat-card .icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin-bottom: 20px;
        }
        
        .stat-card.total .icon {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .stat-card.pending .icon {
            background: linear-gradient(135deg, #ffa751, #ffe259);
            color: white;
        }
        
        .stat-card.completed .icon {
            background: linear-gradient(135deg, #56ab2f, #a8e063);
            color: white;
        }
        
        .stat-card.workshops .icon {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
        }
        
        .stat-card h3 {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 10px;
            font-weight: 500;
        }
        
        .stat-card .number {
            font-size: 42px;
            font-weight: 800;
            color: #2c3e50;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }
        
        .action-btn {
            padding: 25px;
            background: white;
            border: 2px solid #ecf0f1;
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            color: #2c3e50;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        }
        
        .action-btn:hover {
            border-color: #ff3b3f;
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(255, 59, 63, 0.2);
        }
        
        .action-btn i {
            display: block;
            font-size: 32px;
            color: #ff3b3f;
            margin-bottom: 12px;
        }
        
        /* Content Section */
        .content-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .content-section h2 {
            color: #2c3e50;
            margin-bottom: 25px;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #e0e0e0;
        }
        
        table td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            color: #555;
        }
        
        table tr:hover {
            background: #f8f9fa;
        }
        
        /* Badge Styles */
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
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
        
        /* Button Styles */
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-view {
            background: #3498db;
            color: white;
        }
        
        .btn-view:hover {
            background: #2980b9;
        }
        
        .btn-cancel {
            background: #e74c3c;
            color: white;
        }
        
        .btn-cancel:hover {
            background: #c0392b;
        }
        
        /* Empty State */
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
        
        /* Alert Messages */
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
        
        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .welcome-banner h2 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .welcome-banner p {
            opacity: 0.9;
            font-size: 16px;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 0;
            }
            
            .sidebar.active {
                transform: translateX(0);
                width: 260px;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
            }
            
            table {
                font-size: 14px;
            }
            
            table th,
            table td {
                padding: 10px;
            }
        }
        
        /* Mobile Menu Toggle */
        .menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 101;
            background: #ff3b3f;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 20px;
        }
        
        @media (max-width: 768px) {
            .menu-toggle {
                display: block;
            }
        }
        
        /* Scrollbar Styles */
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
    </style>
</head>
<body>
    <!-- Mobile Menu Toggle -->
    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="brand">
            <i class="fas fa-motorcycle"></i>
            <span>Bike Service</span>
        </div>
        <nav>
            <a href="user_dashboard.php" class="active">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
            <a href="browse_workshops.php">
                <i class="fas fa-search"></i>
                <span>Find Workshops</span>
            </a>
            <a href="my_bookings.php">
                <i class="fas fa-calendar-check"></i>
                <span>My Bookings</span>
            </a>
            <a href="book_service.php">
                <i class="fas fa-plus-circle"></i>
                <span>Book Service</span>
            </a>
            <a href="profile.php">
                <i class="fas fa-user"></i>
                <span>My Profile</span>
            </a>
            <a href="index.php">
                <i class="fas fa-globe"></i>
                <span>Back to Home</span>
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
            <div class="user-info">
                <span>👋 <?php echo htmlspecialchars($user_name); ?></span>
                <a href="logout.php" class="btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
        
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <h2>Welcome back, <?php echo htmlspecialchars($user_name); ?>! 🏍️</h2>
            <p>Manage your bike service bookings and find the best workshops across Nepal</p>
        </div>
        
        <!-- Alert Messages -->
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Grid -->
        <div class="stats-grid">
            <div class="stat-card total">
                <div class="icon"><i class="fas fa-clipboard-list"></i></div>
                <h3>Total Bookings</h3>
                <div class="number"><?php echo $total_bookings; ?></div>
            </div>
            
            <div class="stat-card pending">
                <div class="icon"><i class="fas fa-clock"></i></div>
                <h3>Pending Bookings</h3>
                <div class="number"><?php echo $pending_bookings; ?></div>
            </div>
            
            <div class="stat-card completed">
                <div class="icon"><i class="fas fa-check-circle"></i></div>
                <h3>Completed Services</h3>
                <div class="number"><?php echo $completed_bookings; ?></div>
            </div>
            
            <div class="stat-card workshops">
                <div class="icon"><i class="fas fa-store"></i></div>
                <h3>Available Workshops</h3>
                <div class="number"><?php echo $total_workshops; ?></div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="book_service.php" class="action-btn">
                <i class="fas fa-plus-circle"></i>
                Book New Service
            </a>
            <a href="browse_workshops.php" class="action-btn">
                <i class="fas fa-search"></i>
                Find Workshops
            </a>
            <a href="my_bookings.php" class="action-btn">
                <i class="fas fa-calendar-check"></i>
                View All Bookings
            </a>
            <a href="profile.php" class="action-btn">
                <i class="fas fa-user-edit"></i>
                Edit Profile
            </a>
        </div>
        
        <!-- Recent Bookings Section -->
        <div class="content-section">
            <h2><i class="fas fa-calendar-check"></i> Recent Bookings</h2>
            <?php if (count($bookings) > 0): ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Workshop</th>
                                <th>Service Type</th>
                                <th>Bike Model</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
                                <tr>
                                    <td><strong>#<?php echo $booking['id']; ?></strong></td>
                                    <td>
                                        <?php echo htmlspecialchars($booking['workshop_name'] ?? 'N/A'); ?>
                                        <br>
                                        <small style="color: #999;">
                                            <i class="fas fa-map-marker-alt"></i> 
                                            <?php echo htmlspecialchars($booking['city'] ?? 'N/A'); ?>
                                        </small>
                                    </td>
                                    <td><?php echo htmlspecialchars($booking['service_type'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($booking['bike_model'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php 
                                        if ($booking['booking_date']) {
                                            echo date('M d, Y', strtotime($booking['booking_date']));
                                            if ($booking['booking_time']) {
                                                echo '<br><small>' . date('h:i A', strtotime($booking['booking_time'])) . '</small>';
                                            }
                                        } else {
                                            echo date('M d, Y', strtotime($booking['created_at']));
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo strtolower($booking['status'] ?? 'pending'); ?>">
                                            <?php echo ucfirst($booking['status'] ?? 'Pending'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($booking['status'] === 'pending'): ?>
                                                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to cancel this booking?')">
                                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                    <button type="submit" name="cancel_booking" class="btn-sm btn-cancel">
                                                        <i class="fas fa-times"></i> Cancel
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <button class="btn-sm btn-view" disabled style="opacity: 0.5;">
                                                    <?php echo ucfirst($booking['status']); ?>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($total_bookings > 10): ?>
                    <div style="text-align: center; margin-top: 20px;">
                        <a href="my_bookings.php" class="btn">
                            <i class="fas fa-list"></i> View All Bookings
                        </a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h3>No Bookings Yet</h3>
                    <p>You haven't made any service bookings yet. Start by booking a service for your bike!</p>
                    <a href="book_service.php" class="btn">
                        <i class="fas fa-plus-circle"></i> Book Your First Service
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Services Overview -->
        <div class="content-section">
            <h2><i class="fas fa-tools"></i> Available Services</h2>
            <div class="quick-actions">
                <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 10px;">
                    <i class="fas fa-tools" style="font-size: 40px; color: #ff3b3f; margin-bottom: 10px;"></i>
                    <h4 style="color: #2c3e50; margin-bottom: 5px;">General Service</h4>
                    <p style="color: #666; font-size: 14px;">Complete checkup & tuning</p>
                </div>
                <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 10px;">
                    <i class="fas fa-oil-can" style="font-size: 40px; color: #ff3b3f; margin-bottom: 10px;"></i>
                    <h4 style="color: #2c3e50; margin-bottom: 5px;">Oil Change</h4>
                    <p style="color: #666; font-size: 14px;">Engine oil replacement</p>
                </div>
                <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 10px;">
                    <i class="fas fa-battery-full" style="font-size: 40px; color: #ff3b3f; margin-bottom: 10px;"></i>
                    <h4 style="color: #2c3e50; margin-bottom: 5px;">Battery Check</h4>
                    <p style="color: #666; font-size: 14px;">Battery health inspection</p>
                </div>
                <div style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 10px;">
                    <i class="fas fa-motorcycle" style="font-size: 40px; color: #ff3b3f; margin-bottom: 10px;"></i>
                    <h4 style="color: #2c3e50; margin-bottom: 5px;">Emergency Repair</h4>
                    <p style="color: #666; font-size: 14px;">On-road breakdown support</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Mobile sidebar toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('active');
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.querySelector('.menu-toggle');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                    sidebar.classList.remove('active');
                }
            }
        });
        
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