<?php
session_start();
require_once 'db.php';


if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$admin_name = $_SESSION['user_name'];


try {

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings");
    $total_bookings = $stmt->fetch()['total'];
    
   
    $stmt = $pdo->query("SELECT COUNT(*) as pending FROM bookings WHERE status='pending'");
    $pending_bookings = $stmt->fetch()['pending'];
    
   
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM workshops");
    $total_workshops = $stmt->fetch()['total'];
    
   
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role='user'");
    $total_users = $stmt->fetch()['total'];
    
 
    $stmt = $pdo->query("SELECT b.*, u.name as user_name, u.email as user_email, w.name as workshop_name 
      FROM bookings b 
                        LEFT JOIN users u ON b.user_id = u.id 
                        LEFT JOIN workshops w ON b.workshop_id = w.id 
                        ORDER BY b.created_at DESC 
                        LIMIT 10");
    $recent_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Error fetching data: " . $e->getMessage();
    $total_bookings = 0;
    $pending_bookings = 0;
    $total_workshops = 0;
    $total_users = 0;
    $recent_bookings = [];
}


if (isset($_POST['update_status'])) {
    $booking_id = $_POST['booking_id'];
    $new_status = $_POST['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE bookings SET status=? WHERE id=?");
        $stmt->execute([$new_status, $booking_id]);
        $success = "Booking status updated successfully!";
        
      
        $stmt = $pdo->query("SELECT b.*, u.name as user_name, u.email as user_email, w.name as workshop_name 
                            FROM bookings b 
                            LEFT JOIN users u ON b.user_id = u.id 
                            LEFT JOIN workshops w ON b.workshop_id = w.id 
                            ORDER BY b.created_at DESC 
                            LIMIT 10");
        $recent_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $error = "Error updating status";
    }
}

if (isset($_POST['delete_booking'])) {
    $booking_id = $_POST['booking_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id=?");
        $stmt->execute([$booking_id]);
        $success = "Booking deleted successfully!";
        
       
        header("Location: admin_dashboard.php");
        exit;
    } catch (PDOException $e) {
        $error = "Error deleting booking";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Nepal Bike Service</title>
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
        
        .admin-badge {
            background: #ff3b3f;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 30px;
            text-align: center;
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
        
        
        .main-content {
            margin-left: 260px;
            padding: 20px;
            transition: all 0.3s;
        }
        
     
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
        
        .stat-card.bookings .icon {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .stat-card.pending .icon {
            background: linear-gradient(135deg, #ffa751, #ffe259);
            color: white;
        }
        
        .stat-card.workshops .icon {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
        }
        
        .stat-card.users .icon {
            background: linear-gradient(135deg, #56ab2f, #a8e063);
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
        
        
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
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
        
        .btn-update {
            background: #3498db;
            color: white;
        }
        
        .btn-update:hover {
            background: #2980b9;
        }
        
        .btn-delete {
            background: #e74c3c;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c0392b;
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
        
      
        select.status-select {
            padding: 6px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            background: white;
        }
        
        select.status-select:focus {
            outline: none;
            border-color: #ff3b3f;
        }
        
       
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
  
    <button class="menu-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

   
    <div class="sidebar" id="sidebar">
        <div class="brand">
            <i class="fas fa-motorcycle"></i>
            <span>Bike Service</span>
        </div>
        <div class="admin-badge">
            <i class="fas fa-shield-alt"></i> ADMIN PANEL
        </div>
        <nav>
            <a href="admin_dashboard.php" class="active">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
            <a href="manage_bookings.php">
                <i class="fas fa-calendar-check"></i>
                <span>Manage Bookings</span>
            </a>
            <a href="manage_workshops.php">
                <i class="fas fa-store"></i>
                <span>Manage Workshops</span>
            </a>
            <a href="manage_users.php">
                <i class="fas fa-users"></i>
                <span>Manage Users</span>
            </a>
            <a href="index.php">
                <i class="fas fa-globe"></i>
                <span>View Website</span>
            </a>
            <a href="logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </nav>
    </div>
    
   
    <div class="main-content">
        
        <div class="header">
            <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
            <div class="user-info">
                <span>👋 <?php echo htmlspecialchars($admin_name); ?></span>
                <a href="logout.php" class="btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
        
       
        <div class="welcome-banner">
            <h2>Welcome back, <?php echo htmlspecialchars($admin_name); ?>! 🎯</h2>
            <p>Manage your bike service platform efficiently from this dashboard</p>
        </div>
        
       
        <?php if (isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
     
        <div class="stats-grid">
            <div class="stat-card bookings">
                <div class="icon"><i class="fas fa-clipboard-list"></i></div>
                <h3>Total Bookings</h3>
                <div class="number"><?php echo $total_bookings; ?></div>
            </div>
            
            <div class="stat-card pending">
                <div class="icon"><i class="fas fa-clock"></i></div>
                <h3>Pending Bookings</h3>
                <div class="number"><?php echo $pending_bookings; ?></div>
            </div>
            
            <div class="stat-card workshops">
                <div class="icon"><i class="fas fa-store"></i></div>
                <h3>Total Workshops</h3>
                <div class="number"><?php echo $total_workshops; ?></div>
            </div>
            
            <div class="stat-card users">
                <div class="icon"><i class="fas fa-users"></i></div>
                <h3>Registered Users</h3>
                <div class="number"><?php echo $total_users; ?></div>
            </div>
        </div>
        
    
        <div class="quick-actions">
            <a href="manage_bookings.php" class="action-btn">
                <i class="fas fa-calendar-check"></i>
                Manage Bookings
            </a>
            <a href="manage_workshops.php" class="action-btn">
                <i class="fas fa-store"></i>
                Manage Workshops
            </a>
            <a href="manage_users.php" class="action-btn">
                <i class="fas fa-users"></i>
                Manage Users
            </a>
            <a href="add_workshop.php" class="action-btn">
                <i class="fas fa-plus-circle"></i>
                Add Workshop
            </a>
        </div>
        
        
        <div class="content-section">
            <h2><i class="fas fa-calendar-check"></i> Recent Bookings</h2>
            <?php if (count($recent_bookings) > 0): ?>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Workshop</th>
                                <th>Service Type</th>
                                <th>Bike</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_bookings as $booking): ?>
                                <tr>
                                    <td><strong>#<?php echo $booking['id']; ?></strong></td>
                                    <td>
                                        <?php echo htmlspecialchars($booking['user_name'] ?? 'N/A'); ?>
                                        <br>
                                        <small style="color: #999;">
                                            <?php echo htmlspecialchars($booking['user_email'] ?? ''); ?>
                                        </small>
                                    </td>
                                    <td><?php echo htmlspecialchars($booking['workshop_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($booking['service_type']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($booking['bike_model']); ?>
                                        <br>
                                        <small style="color: #999;">
                                            <?php echo htmlspecialchars($booking['bike_number']); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo strtolower($booking['status']); ?>">
                                            <?php echo ucfirst($booking['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <select name="status" class="status-select" onchange="this.form.submit()">
                                                    <option value="pending" <?php echo $booking['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="confirmed" <?php echo $booking['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                    <option value="completed" <?php echo $booking['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                    <option value="cancelled" <?php echo $booking['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                            
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this booking?')">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                <button type="submit" name="delete_booking" class="btn-sm btn-delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="manage_bookings.php" class="btn">
                        <i class="fas fa-list"></i> View All Bookings
                    </a>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 40px;">No bookings found</p>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
    
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('active');
        }
        
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.querySelector('.menu-toggle');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                    sidebar.classList.remove('active');
                }
            }
        });
        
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