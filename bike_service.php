<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->query("SELECT * FROM workshops ORDER BY name");
    $workshops = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching workshops";
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_service'])) {
    $workshop_id = $_POST['workshop_id'];
    $service_type = $_POST['service_type'];
    $booking_date = $_POST['booking_date'];
    $booking_time = $_POST['booking_time'];
    $bike_model = $_POST['bike_model'];
    $bike_number = $_POST['bike_number'];
    $notes = $_POST['notes'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO bookings (user_id, workshop_id, service_type, booking_date, booking_time, bike_model, bike_number, notes) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $workshop_id, $service_type, $booking_date, $booking_time, $bike_model, $bike_number, $notes]);
        
        $success = "Booking created successfully!";
        header("Location: user_dashboard.php");
        exit;
    } catch (PDOException $e) {
        $error = "Error creating booking: " . $e->getMessage();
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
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
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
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
        
        .error {
            background: #fee;
            color: #c33;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #c33;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #155724;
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
        }
        
        .back-link a:hover {
            color: #ff3b3f;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <i class="fas fa-calendar-plus"></i>
            <h1>Book a Service</h1>
            <p style="color: #666;">Fill in the details to book your bike service</p>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="error">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="workshop_id">Select Workshop *</label>
                <select id="workshop_id" name="workshop_id" required>
                    <option value="">Choose a workshop</option>
                    <?php foreach ($workshops as $workshop): ?>
                        <option value="<?php echo $workshop['id']; ?>">
                            <?php echo htmlspecialchars($workshop['name']); ?> - <?php echo htmlspecialchars($workshop['city']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="service_type">Service Type *</label>
                <select id="service_type" name="service_type" required>
                    <option value="">Choose service type</option>
                    <option>General Service</option>
                    <option>Oil Change</option>
                    <option>Battery Check</option>
                    <option>Emergency Repair</option>
                    <option>Engine Overhaul</option>
                    <option>Safety Check</option>
                </select>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="booking_date">Preferred Date *</label>
                    <input type="date" id="booking_date" name="booking_date" 
                           min="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="booking_time">Preferred Time *</label>
                    <input type="time" id="booking_time" name="booking_time" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="bike_model">Bike Model *</label>
                    <input type="text" id="bike_model" name="bike_model" 
                           placeholder="e.g., Yamaha FZ" required>
                </div>
                
                <div class="form-group">
                    <label for="bike_number">Bike Number *</label>
                    <input type="text" id="bike_number" name="bike_number" 
                           placeholder="e.g., BA 12 PA 1234" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="notes">Additional Notes</label>
                <textarea id="notes" name="notes" 
                          placeholder="Any specific issues or requirements..."></textarea>
            </div>
            
            <button type="submit" name="book_service" class="btn">
                <i class="fas fa-check"></i> Confirm Booking
            </button>
        </form>
        
        <div class="back-link">
            <a href="user_dashboard.php">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
</body>
</html>