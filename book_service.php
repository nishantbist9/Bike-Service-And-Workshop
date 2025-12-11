<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$error = '';
$success = '';
$workshops = [];

// Fetch workshops
try {
    $stmt = $pdo->query("SELECT * FROM workshops WHERE is_active = 1 ORDER BY name");
    $workshops = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching workshops: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_service'])) {
    
    // Debug: Log POST data
    error_log("Booking form submitted: " . print_r($_POST, true));
    
    // Get and sanitize form data
    $workshop_id = isset($_POST['workshop_id']) ? (int)$_POST['workshop_id'] : 0;
    $service_type = isset($_POST['service_type']) ? trim($_POST['service_type']) : '';
    $booking_date = isset($_POST['booking_date']) ? trim($_POST['booking_date']) : '';
    $booking_time = isset($_POST['booking_time']) ? trim($_POST['booking_time']) : '';
    $bike_model = isset($_POST['bike_model']) ? trim($_POST['bike_model']) : '';
    $bike_number = isset($_POST['bike_number']) ? trim($_POST['bike_number']) : '';
    $bike_brand = isset($_POST['bike_brand']) ? trim($_POST['bike_brand']) : '';
    $problem_description = isset($_POST['problem_description']) ? trim($_POST['problem_description']) : '';
    $notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';
    // Validate required fields
    $missing_fields = [];
    if (empty($workshop_id)) $missing_fields[] = 'Workshop';
    if (empty($service_type)) $missing_fields[] = 'Service Type';
    if (empty($booking_date)) $missing_fields[] = 'Date';
    if (empty($booking_time)) $missing_fields[] = 'Time';
    if (empty($bike_model)) $missing_fields[] = 'Bike Model';
    if (empty($bike_number)) $missing_fields[] = 'Bike Number';
    if (empty($bike_brand)) $missing_fields[] = 'Bike Brand';

    if (!empty($missing_fields)) {
        $error = "Please fill all required fields: " . implode(', ', $missing_fields);
    } else {
        try {
            // Get estimated cost (with fallback)
            $estimated_cost = 1000.00; // Default
            
            $stmt = $pdo->prepare("SELECT price FROM services WHERE workshop_id = ? AND service_type = ? LIMIT 1");
            $stmt->execute([$workshop_id, $service_type]);
            $service = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($service && isset($service['price'])) {
                $estimated_cost = (float)$service['price'];
                error_log("Found service price: $estimated_cost for $service_type");
            } else {
                error_log("No service price found, using default: $estimated_cost");
            }

            // Insert booking
            $sql = "INSERT INTO bookings (
                user_id, workshop_id, service_type, booking_date, booking_time, 
                bike_model, bike_number, bike_brand, problem_description, notes, 
                estimated_cost, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
                
            $stmt = $pdo->prepare($sql);
            $params = [
                $user_id, $workshop_id, $service_type, $booking_date, $booking_time,
                $bike_model, $bike_number, $bike_brand, $problem_description, $notes,
                $estimated_cost
            ];
            
            error_log("Executing booking insert with params: " . print_r($params, true));
            
            if ($stmt->execute($params)) {
                $booking_id = $pdo->lastInsertId();
                $_SESSION['success_message'] = "Booking created successfully! Booking ID: #$booking_id";
                header("Location: my_bookings.php");
                exit;
            } else {
                $error = "Failed to create booking. Check error logs.";
                error_log("Booking insert failed: " . print_r($stmt->errorInfo(), true));
            }

        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
            error_log("PDO Error in booking: " . $e->getMessage());
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
            error_log("General Error in booking: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Service - Nepal Bike Service</title>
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
            padding: 20px;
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
            max-width: 900px;
            margin: 100px auto 40px;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .header i {
            font-size: 60px;
            color: #ff3b3f;
            margin-bottom: 20px;
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .header p {
            color: #666;
            font-size: 16px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .form-group label .required {
            color: #ff3b3f;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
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
        
        .form-group select {
            cursor: pointer;
        }
        
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #ff3b3f 0%, #ff6163 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(255, 59, 63, 0.4);
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #c33;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #155724;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: #666;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: color 0.3s;
        }
        
        .back-link a:hover {
            color: #ff3b3f;
        }
        
        .debug-info {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 12px;
            color: #1976d2;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 30px 20px;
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
                <a href="browse_workshops.php"><i class="fas fa-search"></i> Browse</a>
                <a href="my_bookings.php"><i class="fas fa-calendar"></i> My Bookings</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="header">
            <i class="fas fa-calendar-plus"></i>
            <h1>Book a Service</h1>
            <p>Fill in the details to book your bike service appointment</p>
        </div>
        
        <!-- Debug Info (remove in production) -->
        <?php if (!empty($workshops)): ?>
        <!-- <div class="debug-info">
            <strong>Debug:</strong> Found <?php echo count($workshops); ?> workshops. User ID: <?php echo $user_id; ?><br>
            PDO available: <?php echo (isset($pdo) && $pdo instanceof PDO) ? 'YES' : 'NO'; ?>
        </div> -->
        <?php endif; ?>
        
        <?php if (!empty($error)): ?>
            <div class="error">
                <i class="fas fa-exclamation-circle"></i> 
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="book_service.php" id="bookingForm">
            <!-- Workshop Selection -->
            <div class="form-group">
                <label for="workshop_id">Select Workshop <span class="required">*</span></label>
                <select id="workshop_id" name="workshop_id" required>
                    <option value="">-- Choose a workshop --</option>
                    <?php foreach ($workshops as $workshop): ?>
                        <option value="<?php echo (int)$workshop['id']; ?>" 
                                <?php echo (isset($_POST['workshop_id']) && $_POST['workshop_id'] == $workshop['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($workshop['name'] . ' - ' . $workshop['city']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Service Type -->
            <div class="form-group">
                <label for="service_type">Service Type <span class="required">*</span></label>
                <select id="service_type" name="service_type" required>
                    <option value="">-- Choose service type --</option>
                    <option value="General Service" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'General Service') ? 'selected' : ''; ?>>General Service</option>
                    <option value="Oil Change" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Oil Change') ? 'selected' : ''; ?>>Oil Change</option>
                    <option value="Battery Check" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Battery Check') ? 'selected' : ''; ?>>Battery Check</option>
                    <option value="Emergency Repair" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Emergency Repair') ? 'selected' : ''; ?>>Emergency Repair</option>
                    <option value="Engine Overhaul" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Engine Overhaul') ? 'selected' : ''; ?>>Engine Overhaul</option>
                    <option value="Chain Cleaning" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Chain Cleaning') ? 'selected' : ''; ?>>Chain Cleaning</option>
                    <option value="Brake Repair" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Brake Repair') ? 'selected' : ''; ?>>Brake Repair</option>
                    <option value="Tire Replacement" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Tire Replacement') ? 'selected' : ''; ?>>Tire Replacement</option>
                    <option value="Electrical Check" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Electrical Check') ? 'selected' : ''; ?>>Electrical Check</option>
                    <option value="Other" <?php echo (isset($_POST['service_type']) && $_POST['service_type'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            
            <!-- Date and Time -->
            <div class="form-row">
                <div class="form-group">
                    <label for="booking_date">Preferred Date <span class="required">*</span></label>
                    <input type="date" id="booking_date" name="booking_date" 
                           min="<?php echo date('Y-m-d'); ?>" 
                           max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>"
                           value="<?php echo isset($_POST['booking_date']) ? htmlspecialchars($_POST['booking_date']) : date('Y-m-d'); ?>"
                           required>
                </div>
                <div class="form-group">
                    <label for="booking_time">Preferred Time <span class="required">*</span></label>
                    <input type="time" id="booking_time" name="booking_time" 
                           min="08:00" max="18:00"
                           value="<?php echo isset($_POST['booking_time']) ? htmlspecialchars($_POST['booking_time']) : '10:00'; ?>"
                           required>
                </div>
            </div>
            
            <!-- Bike Details -->
            <div class="form-row">
                <div class="form-group">
                    <label for="bike_brand">Bike Brand <span class="required">*</span></label>
                    <select id="bike_brand" name="bike_brand" required>
                        <option value="">-- Select brand --</option>
                        <option value="Royal Enfield" <?php echo (isset($_POST['bike_brand']) && $_POST['bike_brand'] == 'Royal Enfield') ? 'selected' : ''; ?>>Royal Enfield</option>
                        <option value="Yamaha" <?php echo (isset($_POST['bike_brand']) && $_POST['bike_brand'] == 'Yamaha') ? 'selected' : ''; ?>>Yamaha</option>
                        <option value="Honda" <?php echo (isset($_POST['bike_brand']) && $_POST['bike_brand'] == 'Honda') ? 'selected' : ''; ?>>Honda</option>
                        <option value="Bajaj" <?php echo (isset($_POST['bike_brand']) && $_POST['bike_brand'] == 'Bajaj') ? 'selected' : ''; ?>>Bajaj</option>
                        <option value="Hero" <?php echo (isset($_POST['bike_brand']) && $_POST['bike_brand'] == 'Hero') ? 'selected' : ''; ?>>Hero</option>
                        <option value="TVS" <?php echo (isset($_POST['bike_brand']) && $_POST['bike_brand'] == 'TVS') ? 'selected' : ''; ?>>TVS</option>
                        <option value="KTM" <?php echo (isset($_POST['bike_brand']) && $_POST['bike_brand'] == 'KTM') ? 'selected' : ''; ?>>KTM</option>
                        <option value="Suzuki" <?php echo (isset($_POST['bike_brand']) && $_POST['bike_brand'] == 'Suzuki') ? 'selected' : ''; ?>>Suzuki</option>
                        <option value="Kawasaki" <?php echo (isset($_POST['bike_brand']) && $_POST['bike_brand'] == 'Kawasaki') ? 'selected' : ''; ?>>Kawasaki</option>
                        <option value="Other" <?php echo (isset($_POST['bike_brand']) && $_POST['bike_brand'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="bike_model">Bike Model <span class="required">*</span></label>
                    <input type="text" id="bike_model" name="bike_model" 
                           placeholder="e.g., Classic 350, FZ-S V3, Pulsar 150" 
                           value="<?php echo isset($_POST['bike_model']) ? htmlspecialchars($_POST['bike_model']) : ''; ?>"
                           required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="bike_number">Bike Registration Number <span class="required">*</span></label>
                <input type="text" id="bike_number" name="bike_number" 
                       placeholder="e.g., BA 12 PA 1234" 
                       value="<?php echo isset($_POST['bike_number']) ? htmlspecialchars($_POST['bike_number']) : ''; ?>"
                       required>
            </div>
            
            <div class="form-group">
                <label for="problem_description">Problem Description (Optional)</label>
                <textarea id="problem_description" name="problem_description" 
                          placeholder="Describe any specific issues or problems with your bike...">
                    <?php echo isset($_POST['problem_description']) ? htmlspecialchars($_POST['problem_description']) : ''; ?>
                </textarea>
            </div>
            
            <div class="form-group">
                <label for="notes">Additional Notes (Optional)</label>
                <textarea id="notes" name="notes" 
                          placeholder="Any special requirements or instructions...">
                    <?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?>
                </textarea>
            </div>
            
            <input type="submit" name="book_service" class="btn" id="submitBtn" value="Confirm Booking">
        </form>
        
        <div class="back-link">
            <a href="user_dashboard.php">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
    <!-- checking date and time validation from php -->

</body>
</html>
