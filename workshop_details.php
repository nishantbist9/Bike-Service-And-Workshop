<?php
session_start();
require_once 'db.php';

// Get workshop ID from URL
$workshop_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch workshop details
$workshop = null;
$services = [];
$reviews = [];

if ($workshop_id > 0) {
    try {
        // Get workshop info
        $stmt = $pdo->prepare("SELECT * FROM workshops WHERE id = ?");
        $stmt->execute([$workshop_id]);
        $workshop = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($workshop) {
            // Get workshop services
            $stmt = $pdo->prepare("SELECT * FROM services WHERE workshop_id = ? AND is_available = 1");
            $stmt->execute([$workshop_id]);
            $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get workshop reviews (you can add a reviews table later)
            // For now, we'll show booking count
            $stmt = $pdo->prepare("SELECT COUNT(*) as booking_count FROM bookings WHERE workshop_id = ?");
            $stmt->execute([$workshop_id]);
            $booking_stats = $stmt->fetch();
        }
    } catch (PDOException $e) {
        $error = "Error loading workshop details";
    }
} else {
    $error = "Invalid workshop ID";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($workshop['name']) ? $workshop['name'] : 'Workshop Details'; ?> - Nepal Bike Service</title>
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
        }
        
        .navbar {
            background: #2c3e50;
            padding: 15px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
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
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .back-link {
            margin-bottom: 20px;
        }
        
        .back-link a {
            color: #666;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .back-link a:hover {
            color: #ff3b3f;
        }
        
        .workshop-header {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            gap: 30px;
            align-items: start;
        }
        
        .workshop-info {
            flex: 1;
        }
        
        .workshop-info h1 {
            color: #2c3e50;
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .workshop-meta {
            display: flex;
            gap: 20px;
            margin: 20px 0;
            flex-wrap: wrap;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
        }
        
        .rating {
            color: #ff9800;
            font-weight: 600;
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
        
        .content-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .content-section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .service-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            border: 2px solid #e0e0e0;
        }
        
        .service-card h4 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .service-price {
            color: #ff3b3f;
            font-size: 20px;
            font-weight: 700;
            margin: 10px 0;
        }
        
        .error-message {
            text-align: center;
            padding: 100px 20px;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .workshop-header {
                flex-direction: column;
            }
            .services-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <a href="index.php" class="brand">
                <i class="fas fa-motorcycle"></i>
                Nepal Bike Service
            </a>
            <div class="nav-links">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="user_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                    <a href="browse_workshops.php"><i class="fas fa-search"></i> Browse</a>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                    <a href="register.php"><i class="fas fa-user-plus"></i> Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <?php if (isset($error)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle" style="font-size: 60px; color: #ccc; margin-bottom: 20px;"></i>
                <h2><?php echo $error; ?></h2>
                <p style="margin-top: 20px;">
                    <a href="browse_workshops.php" class="btn">Browse Workshops</a>
                </p>
            </div>
        <?php elseif (!$workshop): ?>
            <div class="error-message">
                <i class="fas fa-search" style="font-size: 60px; color: #ccc; margin-bottom: 20px;"></i>
                <h2>Workshop not found</h2>
                <p style="margin-top: 20px;">
                    <a href="browse_workshops.php" class="btn">Browse Workshops</a>
                </p>
            </div>
        <?php else: ?>
            <div class="back-link">
                <a href="browse_workshops.php">
                    <i class="fas fa-arrow-left"></i> Back to Workshops
                </a>
            </div>
            
            <div class="workshop-header">
                <div class="workshop-info">
                    <h1><?php echo htmlspecialchars($workshop['name']); ?></h1>
                    
                    <div class="workshop-meta">
                        <div class="meta-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo htmlspecialchars($workshop['address']); ?>, <?php echo htmlspecialchars($workshop['city']); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-phone"></i>
                            <span><?php echo htmlspecialchars($workshop['contact']); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-envelope"></i>
                            <span><?php echo htmlspecialchars($workshop['email']); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-star"></i>
                            <span class="rating"><?php echo $workshop['rating']; ?>/5.0</span>
                        </div>
                        <?php if (isset($booking_stats)): ?>
                        <div class="meta-item">
                            <i class="fas fa-calendar-check"></i>
                            <span><?php echo $booking_stats['booking_count']; ?> bookings</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($workshop['description']): ?>
                        <p style="color: #666; line-height: 1.6; margin: 20px 0;">
                            <?php echo htmlspecialchars($workshop['description']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="book_service.php?workshop_id=<?php echo $workshop_id; ?>" class="btn">
                            <i class="fas fa-calendar-plus"></i> Book Service
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="btn">
                            <i class="fas fa-sign-in-alt"></i> Login to Book Service
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="content-section">
                <h2><i class="fas fa-wrench"></i> Available Services</h2>
                
                <?php if (count($services) > 0): ?>
                    <div class="services-grid">
                        <?php foreach ($services as $service): ?>
                            <div class="service-card">
                                <h4><?php echo htmlspecialchars($service['service_type']); ?></h4>
                                <?php if ($service['description']): ?>
                                    <p style="color: #666; font-size: 14px; margin-bottom: 10px;">
                                        <?php echo htmlspecialchars($service['description']); ?>
                                    </p>
                                <?php endif; ?>
                                <div class="service-price">
                                    NPR <?php echo number_format($service['price'], 2); ?>
                                </div>
                                <p style="color: #666; font-size: 14px;">
                                    <i class="fas fa-clock"></i> Duration: <?php echo htmlspecialchars($service['duration']); ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color: #666; text-align: center; padding: 40px;">No services available for this workshop.</p>
                <?php endif; ?>
            </div>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <div style="text-align: center; margin-top: 30px;">
                    <a href="book_service.php?workshop_id=<?php echo $workshop_id; ?>" class="btn" style="padding: 15px 40px; font-size: 18px;">
                        <i class="fas fa-calendar-check"></i> Book Service Now
                    </a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>