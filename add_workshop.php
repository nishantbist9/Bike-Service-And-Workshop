<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_workshop'])) {
    $name = trim($_POST['name']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $contact = trim($_POST['contact']);
    $email = trim($_POST['email']);
    $service_type = trim($_POST['service_type']);
    $description = trim($_POST['description']);
    $rating = floatval($_POST['rating']);
    
    // Validation
    if (empty($name) || empty($city) || empty($contact)) {
        $error = "Please fill all required fields!";
    } else {
        try {
            // Insert workshop
            $stmt = $pdo->prepare("INSERT INTO workshops (name, address, city, contact, email, service_type, description, rating, is_active) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$name, $address, $city, $contact, $email, $service_type, $description, $rating]);
            
            $workshop_id = $pdo->lastInsertId();
            $success = "Workshop added successfully! ID: #$workshop_id";
            
            // Add default services
            $default_services = [
                ['General Service', 'Complete bike checkup and tuning', 1500.00, '2-3 hours'],
                ['Oil Change', 'Engine oil replacement', 800.00, '1 hour'],
                ['Battery Check', 'Battery health inspection', 500.00, '30 minutes'],
                ['Emergency Repair', 'On-road breakdown support', 2000.00, 'Immediate']
            ];
            
            foreach ($default_services as $service) {
                $stmt = $pdo->prepare("INSERT INTO services (workshop_id, service_type, description, price, duration, is_available) 
                                       VALUES (?, ?, ?, ?, ?, 1)");
                $stmt->execute([$workshop_id, $service[0], $service[1], $service[2], $service[3]]);
            }
            
            // Clear form after successful submission
            $_POST = array();
            
        } catch (PDOException $e) {
            $error = "Error adding workshop: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Workshop - Admin</title>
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
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 260px;
            background: #2c3e50;
            padding: 20px;
            overflow-y: auto;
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
        
        .main-content {
            margin-left: 260px;
            padding: 20px;
        }
        
        .header {
            background: white;
            padding: 25px 35px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 32px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            max-width: 800px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #ff3b3f;
            box-shadow: 0 0 0 3px rgba(255, 59, 63, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-submit {
            background: #ff3b3f;
            color: white;
            font-size: 16px;
        }
        
        .btn-submit:hover {
            background: #e63339;
        }
        
        .btn-back {
            background: #6c757d;
            color: white;
            text-decoration: none;
        }
        
        .btn-back:hover {
            background: #5a6268;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #c82333;
        }
        
        .rating-input {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .rating-input input {
            width: 100px;
        }
        
        .rating-stars {
            color: #ff9800;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="brand">
            <i class="fas fa-motorcycle"></i>
            <span>Admin Panel</span>
        </div>
        <nav>
            <a href="admin_dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="manage_bookings.php"><i class="fas fa-calendar-check"></i> Manage Bookings</a>
            <a href="manage_workshops.php"><i class="fas fa-store"></i> Manage Workshops</a>
            <a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a>
            <a href="add_workshop.php" class="active"><i class="fas fa-plus-circle"></i> Add Workshop</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-plus-circle"></i> Add New Workshop</h1>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Workshop Name *</label>
                        <input type="text" id="name" name="name" 
                               value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" 
                               placeholder="Enter workshop name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="city">City *</label>
                        <select id="city" name="city" required>
                            <option value="">Select City</option>
                            <option value="Kathmandu" <?php echo (isset($_POST['city']) && $_POST['city'] == 'Kathmandu') ? 'selected' : ''; ?>>Kathmandu</option>
                            <option value="Pokhara" <?php echo (isset($_POST['city']) && $_POST['city'] == 'Pokhara') ? 'selected' : ''; ?>>Pokhara</option>
                            <option value="Lalitpur" <?php echo (isset($_POST['city']) && $_POST['city'] == 'Lalitpur') ? 'selected' : ''; ?>>Lalitpur</option>
                            <option value="Bhaktapur" <?php echo (isset($_POST['city']) && $_POST['city'] == 'Bhaktapur') ? 'selected' : ''; ?>>Bhaktapur</option>
                            <option value="Butwal" <?php echo (isset($_POST['city']) && $_POST['city'] == 'Butwal') ? 'selected' : ''; ?>>Butwal</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" placeholder="Full address of the workshop"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="contact">Contact Number *</label>
                        <input type="text" id="contact" name="contact" 
                               value="<?php echo isset($_POST['contact']) ? htmlspecialchars($_POST['contact']) : ''; ?>" 
                               placeholder="e.g., 01-4445566 or 98XXXXXXXX" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                               placeholder="workshop@email.com">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="service_type">Service Type *</label>
                    <select id="service_type" name="service_type" required>
                        <option value="">Select Service Type</option>
                        <option value="General Service" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'General Service') ? 'selected' : ''; ?>>General Service</option>
                        <option value="Engine Overhaul" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Engine Overhaul') ? 'selected' : ''; ?>>Engine Overhaul</option>
                        <option value="All Services" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'All Services') ? 'selected' : ''; ?>>All Services</option>
                        <option value="Emergency Repair" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Emergency Repair') ? 'selected' : ''; ?>>Emergency Repair</option>
                        <option value="Specialized Repair" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Specialized Repair') ? 'selected' : ''; ?>>Specialized Repair</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="rating">Rating (0-5)</label>
                    <div class="rating-input">
                        <input type="number" id="rating" name="rating" 
                               value="<?php echo isset($_POST['rating']) ? htmlspecialchars($_POST['rating']) : '0.0'; ?>" 
                               min="0" max="5" step="0.1" required>
                        <div class="rating-stars" id="ratingDisplay">
                            <i class="fas fa-star"></i> <span id="ratingValue">0.0</span>/5.0
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" 
                              placeholder="Describe the workshop, services offered, specialties, etc."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>
                
                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <button type="submit" name="add_workshop" class="btn btn-submit">
                        <i class="fas fa-save"></i> Add Workshop
                    </button>
                    
                    <a href="manage_workshops.php" class="btn btn-back">
                        <i class="fas fa-arrow-left"></i> Back to Workshops
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Update rating display
        document.getElementById('rating').addEventListener('input', function() {
            const rating = parseFloat(this.value) || 0;
            document.getElementById('ratingValue').textContent = rating.toFixed(1);
            
            // Update stars color
            const stars = document.querySelectorAll('.rating-stars i');
            stars.forEach(star => {
                star.style.color = rating >= 3 ? '#ff9800' : '#ccc';
            });
        });
        
        // Initialize rating display
        document.getElementById('rating').dispatchEvent(new Event('input'));
    </script>
</body>
</html>