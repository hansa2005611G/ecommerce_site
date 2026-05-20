<?php
// client/register.php
$pdo = null;
$error = null;
$success = null;

try {
    require_once '../includes/config.php';
} catch (\PDOException $e) {
    $pdo = null;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if already logged in
if (isset($_SESSION['role']) && $_SESSION['role'] === 'client') {
    header("Location: /client/");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        if ($pdo) {
            try {
                // Check if email is taken
                $stmtCheckEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
                $stmtCheckEmail->execute([$email]);
                if ($stmtCheckEmail->fetch()) {
                    $error = "This email address is already registered.";
                } else {
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                    $stmtUser = $pdo->prepare("INSERT INTO users (client_id, email, password_hash, role) VALUES (NULL, ?, ?, 'client')");
                    $stmtUser->execute([$email, $passwordHash]);
                    
                    // Auto login
                    $_SESSION['user_id'] = $pdo->lastInsertId();
                    $_SESSION['role'] = 'client';
                    $_SESSION['tenant_id'] = null;
                    $_SESSION['current_tenant'] = null;
                    
                    header("Location: /client/");
                    exit;
                }
            } catch (\PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        } else {
            // Database is offline - allow simulated registration for demo purposes
            if (isset($_POST['demo_mode'])) {
                $_SESSION['user_id'] = rand(100, 999);
                $_SESSION['role'] = 'client';
                $_SESSION['tenant_id'] = null;
                $_SESSION['current_tenant'] = null;
                header("Location: /client/");
                exit;
            } else {
                $error = "Database Connection Offline. Fill the form and tick 'Proceed in Demo Mode' to simulate registration.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Sign Up | Create Account</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #07070E;
            --surface-color: rgba(255, 255, 255, 0.03);
            --border-color: rgba(255, 255, 255, 0.06);
            --accent-color: #3B82F6;
            --accent-glow: rgba(59, 130, 246, 0.2);
            --text-main: #F3F4F6;
            --text-muted: #9CA3AF;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-color);
            background-image: radial-gradient(circle at 80% 20%, rgba(59, 130, 246, 0.15) 0%, transparent 50%),
                              radial-gradient(circle at 20% 80%, rgba(139, 92, 246, 0.1) 0%, transparent 50%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
        }

        .register-card {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            padding: 3rem 2.5rem;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        .header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .header h1 {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .header p {
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .form-group input {
            width: 100%;
            padding: 0.9rem 1.2rem;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            font-family: inherit;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--accent-color);
            box-shadow: 0 0 12px var(--accent-glow);
            background: rgba(255, 255, 255, 0.08);
        }

        .btn-submit {
            width: 100%;
            padding: 0.9rem;
            border-radius: 12px;
            background: var(--accent-color);
            border: none;
            color: #FFF;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-top: 1rem;
        }

        .btn-submit:hover {
            opacity: 0.9;
            box-shadow: 0 4px 15px var(--accent-glow);
        }

        .error-banner {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #EF4444;
            padding: 0.8rem 1.2rem;
            border-radius: 12px;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-top: 1rem;
        }

        .checkbox-container input {
            width: auto;
        }

        .footer-links {
            margin-top: 2rem;
            text-align: center;
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        .footer-links a {
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 600;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <div class="register-card">
        <div class="header">
            <h1>Create Account</h1>
            <p>Join the platform to browse, purchase, and manage custom shops</p>
        </div>

        <?php if ($error): ?>
            <div class="error-banner"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="customer@platform.com" required>
            </div>

            <div class="form-group">
                <label for="password">Password (min. 6 chars)</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>

            <?php if (!$pdo): ?>
                <div class="checkbox-container">
                    <input type="checkbox" id="demo_mode" name="demo_mode" value="1" checked>
                    <label for="demo_mode">Proceed in Demo Mode (Simulated Database)</label>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn-submit">Sign Up</button>
        </form>

        <div class="footer-links">
            Already have an account? <a href="/client/login.php">Log In</a>
            <br><br>
            <a href="/" style="font-weight: normal; font-size: 0.8rem;">← Back to Storefront</a>
        </div>
    </div>

</body>
</html>
