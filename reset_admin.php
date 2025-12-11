<?php
require_once 'db.php';

echo "<h2>Admin Password Reset Tool</h2>";

if (isset($_POST['reset'])) {
    $new_password = 'admin123';
    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
    
    try {
        // Check if admin exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = 'admin@bikeservice.com'");
        $stmt->execute();
        $admin = $stmt->fetch();
        
        if ($admin) {
            // Update existing admin
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = 'admin@bikeservice.com'");
            $stmt->execute([$hashed]);
            echo "<div style='background: #d4edda; padding: 20px; margin: 20px 0; border-radius: 8px;'>";
            echo "<h3 style='color: #155724;'>✓ Success!</h3>";
            echo "<p>Admin password has been reset to: <strong>admin123</strong></p>";
            echo "<p>Email: <strong>admin@bikeservice.com</strong></p>";
            echo "<p><a href='login.php' style='color: #155724;'>→ Go to Login Page</a></p>";
            echo "</div>";
        } else {
            // Create new admin
            $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role, is_verified) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute(['Admin User', 'admin@bikeservice.com', '9801234567', $hashed, 'admin', 1]);
            echo "<div style='background: #d4edda; padding: 20px; margin: 20px 0; border-radius: 8px;'>";
            echo "<h3 style='color: #155724;'>✓ Admin Account Created!</h3>";
            echo "<p>Email: <strong>admin@bikeservice.com</strong></p>";
            echo "<p>Password: <strong>admin123</strong></p>";
            echo "<p><a href='login.php' style='color: #155724;'>→ Go to Login Page</a></p>";
            echo "</div>";
        }
        
        // Verify the password works
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = 'admin@bikeservice.com'");
        $stmt->execute();
        $admin = $stmt->fetch();
        
        if (password_verify('admin123', $admin['password'])) {
            echo "<div style='background: #d1ecf1; padding: 15px; margin: 10px 0; border-radius: 8px; color: #0c5460;'>";
            echo "✓ Password verification test: <strong>PASSED</strong>";
            echo "</div>";
        } else {
            echo "<div style='background: #f8d7da; padding: 15px; margin: 10px 0; border-radius: 8px; color: #721c24;'>";
            echo "✗ Password verification test: <strong>FAILED</strong>";
            echo "</div>";
        }
        
    } catch (Exception $e) {
        echo "<div style='background: #f8d7da; padding: 20px; margin: 20px 0; border-radius: 8px; color: #721c24;'>";
        echo "<h3>✗ Error!</h3>";
        echo "<p>" . $e->getMessage() . "</p>";
        echo "</div>";
    }
}

// Show current admin info
try {
    $stmt = $pdo->prepare("SELECT id, name, email, role, created_at FROM users WHERE email = 'admin@bikeservice.com'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    echo "<div style='background: #f8f9fa; padding: 20px; margin: 20px 0; border-radius: 8px;'>";
    echo "<h3>Current Admin Account Status:</h3>";
    if ($admin) {
        echo "<p>✓ Admin account exists</p>";
        echo "<p>ID: " . $admin['id'] . "</p>";
        echo "<p>Name: " . $admin['name'] . "</p>";
        echo "<p>Email: " . $admin['email'] . "</p>";
        echo "<p>Role: " . $admin['role'] . "</p>";
    } else {
        echo "<p>✗ No admin account found with email: admin@bikeservice.com</p>";
    }
    echo "</div>";
} catch (Exception $e) {
    echo "<p>Error checking admin: " . $e->getMessage() . "</p>";
}
?>

<form method="POST" style="margin: 20px 0;">
    <button type="submit" name="reset" style="padding: 15px 30px; background: #ff3b3f; color: white; border: none; border-radius: 8px; font-size: 16px; cursor: pointer;">
        🔧 Reset/Create Admin Password
    </button>
</form>

<p style="color: #666; font-size: 14px;">
    This will set the admin password to: <strong>admin123</strong>
</p>

<hr style="margin: 30px 0;">

<p><a href="login.php" style="color: #ff3b3f; text-decoration: none;">← Back to Login</a></p>