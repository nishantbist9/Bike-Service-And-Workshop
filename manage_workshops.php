<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';

// Handle workshop deletion
if (isset($_POST['delete_workshop'])) {
    $workshop_id = $_POST['workshop_id'];
    
    try {
        // First delete related services
        $stmt = $pdo->prepare("DELETE FROM services WHERE workshop_id = ?");
        $stmt->execute([$workshop_id]);
        
        // Then delete the workshop
        $stmt = $pdo->prepare("DELETE FROM workshops WHERE id = ?");
        $stmt->execute([$workshop_id]);
        
        $success = "Workshop deleted successfully!";
    } catch (PDOException $e) {
        $error = "Error deleting workshop: " . $e->getMessage();
    }
}

// Toggle workshop status (active/inactive)
if (isset($_POST['toggle_status'])) {
    $workshop_id = $_POST['workshop_id'];
    
    try {
        $stmt = $pdo->prepare("SELECT is_active FROM workshops WHERE id = ?");
        $stmt->execute([$workshop_id]);
        $workshop = $stmt->fetch();
        
        if ($workshop) {
            $new_status = $workshop['is_active'] ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE workshops SET is_active = ? WHERE id = ?");
            $stmt->execute([$new_status, $workshop_id]);
            
            $status_text = $new_status ? 'activated' : 'deactivated';
            $success = "Workshop $status_text successfully!";
        }
    } catch (PDOException $e) {
        $error = "Error updating workshop status: " . $e->getMessage();
    }
}

// Fetch all workshops
try {
    $stmt = $pdo->query("SELECT * FROM workshops ORDER BY created_at DESC");
    $workshops = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching workshops: " . $e->getMessage();
    $workshops = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Workshops - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Same sidebar and header styles as manage_bookings.php */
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #2c3e50;
            font-size: 32px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .content-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .workshops-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }
        
        .workshop-card {
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s;
        }
        
        .workshop-card:hover {
            border-color: #ff3b3f;
            box-shadow: 0 5px 15px rgba(255, 59, 63, 0.1);
        }
        
        .workshop-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .workshop-header h3 {
            color: #2c3e50;
            font-size: 20px;
        }
        
        .workshop-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }
        
        .workshop-info {
            margin-bottom: 15px;
        }
        
        .workshop-info p {
            color: #666;
            margin: 8px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .workshop-info i {
            color: #ff3b3f;
            width: 20px;
        }
        
        .workshop-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-edit {
            background: #3498db;
            color: white;
        }
        
        .btn-delete {
            background: #e74c3c;
            color: white;
        }
        
        .btn-toggle {
            background: #f39c12;
            color: white;
        }
        
        .btn-add {
            background: #ff3b3f;
            color: white;
            padding: 10px 20px;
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
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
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
            <a href="manage_workshops.php" class="active"><i class="fas fa-store"></i> Manage Workshops</a>
            <a href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a>
            <a href="add_workshop.php"><i class="fas fa-plus-circle"></i> Add Workshop</a>
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </nav>
    </div>
    
    <div class="main-content">
        <div class="header">
            <h1><i class="fas fa-store"></i> Manage Workshops</h1>
            <a href="add_workshop.php" class="btn btn-add">
                <i class="fas fa-plus"></i> Add New Workshop
            </a>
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
        
        <div class="content-section">
            <h2>All Workshops (<?php echo count($workshops); ?>)</h2>
            
            <?php if (count($workshops) > 0): ?>
                <div class="workshops-grid">
                    <?php foreach ($workshops as $workshop): ?>
                        <div class="workshop-card">
                            <div class="workshop-header">
                                <h3><?php echo htmlspecialchars($workshop['name']); ?></h3>
                                <span class="workshop-status <?php echo $workshop['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo $workshop['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </div>
                            
                            <div class="workshop-info">
                                <p>
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($workshop['address']); ?>, <?php echo htmlspecialchars($workshop['city']); ?>
                                </p>
                                <p>
                                    <i class="fas fa-phone"></i>
                                    <?php echo htmlspecialchars($workshop['contact']); ?>
                                </p>
                                <p>
                                    <i class="fas fa-envelope"></i>
                                    <?php echo htmlspecialchars($workshop['email']); ?>
                                </p>
                                <p>
                                    <i class="fas fa-wrench"></i>
                                    <?php echo htmlspecialchars($workshop['service_type']); ?>
                                </p>
                                <p>
                                    <i class="fas fa-star"></i>
                                    Rating: <?php echo $workshop['rating']; ?>/5.0
                                </p>
                                <?php if ($workshop['description']): ?>
                                    <p style="margin-top: 10px; color: #555;">
                                        <i class="fas fa-info-circle"></i>
                                        <?php echo htmlspecialchars(substr($workshop['description'], 0, 100)); ?>...
                                    </p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="workshop-actions">
                                <a href="edit_workshop.php?id=<?php echo $workshop['id']; ?>" class="btn btn-edit">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="workshop_id" value="<?php echo $workshop['id']; ?>">
                                    <button type="submit" name="toggle_status" class="btn btn-toggle">
                                        <i class="fas fa-power-off"></i> <?php echo $workshop['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </form>
                                
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this workshop? This will also delete all associated services.')">
                                    <input type="hidden" name="workshop_id" value="<?php echo $workshop['id']; ?>">
                                    <button type="submit" name="delete_workshop" class="btn btn-delete">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-store-slash" style="font-size: 60px; margin-bottom: 20px;"></i>
                    <h3>No Workshops Found</h3>
                    <p>Add your first workshop to get started!</p>
                    <a href="add_workshop.php" class="btn btn-add" style="margin-top: 20px;">
                        <i class="fas fa-plus"></i> Add Workshop
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>