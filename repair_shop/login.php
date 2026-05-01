<?php
require_once 'config.php';

// If already logged in, redirect to dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (!empty($username) && !empty($password)) {
        $conn = getConnection();
        $stmt = $conn->prepare("SELECT id, username, password, full_name FROM admin_users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_username'] = $user['username'];
                $_SESSION['admin_name'] = $user['full_name'];
                
                header('Location: dashboard.php');
                exit();
            } else {
                $error = 'Invalid username or password!';
            }
        } else {
            $error = 'Invalid username or password!';
        }
        
        $stmt->close();
        $conn->close();
    } else {
        $error = 'Please fill in all fields!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login - Daren's Computer Repair</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', sans-serif;
}

/* === BLURRED BACKGROUND === */
.bg {
    position: fixed;
    inset: 0;
    background: url("images/login-bg.jpg") no-repeat center center/cover;
    filter: blur(10px);
    z-index: -2;
}

.bg::after {
    content: "";
    position: absolute;
    inset: 0;
    background: rgba(0, 0, 0, 0.45);
}

/* === LOGIN BOX === */
body {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
}

.login-container {
    background: rgba(255, 255, 255, 0.95);
    padding: 3rem;
    border-radius: 15px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.4);
    width: 100%;
    max-width: 450px;
}

.login-header {
    text-align: center;
    margin-bottom: 2rem;
}

.login-header h1 {
    color: #2C3E50;
    margin-bottom: 0.5rem;
}

.login-header p {
    color: #7f8c8d;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    font-weight: 600;
    display: block;
    margin-bottom: 6px;
}

.form-group input {
    width: 100%;
    padding: 12px 15px;
    border-radius: 8px;
    border: 2px solid #e0e0e0;
    font-size: 1rem;
}

.form-group input:focus {
    border-color: #667eea;
    outline: none;
}

/* === BUTTONS === */
.login-btn {
    width: 100%;
    padding: 14px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: bold;
    cursor: pointer;
}

.login-btn:hover {
    transform: translateY(-2px);
}

/* Register */
.register-box {
    margin-top: 1.5rem;
    text-align: center;
}

.register-box p {
    color: #555;
    margin-bottom: 8px;
}

.register-btn {
    display: inline-block;
    padding: 10px 22px;
    background: #2ecc71;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 600;
}

.register-btn:hover {
    background: #27ae60;
}

/* Error */
.error-message {
    background: #e74c3c;
    color: white;
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    text-align: center;
}
</style>
</head>

<body>

<div class="bg"></div>

<div class="login-container">
    <div class="login-header">
        <h1>🔐 Admin Login</h1>
        <p>Daren's Computer Repair Dashboard</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="error-message"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" required autofocus>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>

        <button class="login-btn">Login to Dashboard</button>
    </form>

    <!-- REGISTER BUTTON -->
    <div class="register-box">
        <p>Don't have an account?</p>
        <a href="register.php" class="register-btn">Create Admin Account</a>
    </div>
</div>

</body>
</html>
