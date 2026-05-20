<?php
// client/login.php
$pdo = null;
$error = null;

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
    } else {
        if ($pdo) {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password_hash'])) {
                    if ($user['role'] === 'client') {
                        $clientStore = null;
                        if ($user['client_id'] !== null) {
                            $stmtClient = $pdo->prepare("SELECT * FROM clients WHERE id = ? LIMIT 1");
                            $stmtClient->execute([$user['client_id']]);
                            $clientStore = $stmtClient->fetch();
                        }
                        
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['tenant_id'] = $user['client_id'];
                        $_SESSION['current_tenant'] = $clientStore;
                        
                        header("Location: /client/");
                        exit;
                    } else {
                        $error = "Access denied: Unauthorized role.";
                    }
                } else {
                    $error = "Invalid email or password.";
                }
            } catch (\PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        } else {
            // Database offline demo mode fallback
            if ($email === 'client_withstore@platform.com' && $password === 'admin123') {
                $_SESSION['user_id'] = 888;
                $_SESSION['role'] = 'client';
                $_SESSION['tenant_id'] = 1;
                $_SESSION['current_tenant'] = [
                    'id' => 1,
                    'name' => 'Test Shop (Offline Demo)',
                    'subdomain' => 'client1',
                    'status' => 'active'
                ];
                header("Location: /client/");
                exit;
            } elseif ($email === 'client_nostore@platform.com' && $password === 'admin123') {
                $_SESSION['user_id'] = 777;
                $_SESSION['role'] = 'client';
                $_SESSION['tenant_id'] = null;
                $_SESSION['current_tenant'] = null;
                header("Location: /client/");
                exit;
            } else {
                $error = "Invalid credentials (or Database Offline).";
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
    <title>Client Sign In | Platform Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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

        .login-card {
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
            font-weight: 700;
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

        .demo-credentials {
            margin-top: 2rem;
            padding: 1rem;
            border-radius: 12px;
            background: rgba(59, 130, 246, 0.05);
            border: 1px dashed rgba(59, 130, 246, 0.2);
            font-size: 0.8rem;
            line-height: 1.4;
        }
    </style>
</head>
<body>

    <div class="login-card">
        <div class="header">
            <h1>Client Portal</h1>
            <p>Sign in to manage your account and store</p>
        </div>

        <?php if ($error): ?>
            <div class="error-banner"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" placeholder="client@platform.com" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn-submit">Login</button>
        </form>

        <div class="footer-links">
            Don't have an account? <a href="/client/register.php">Sign Up</a>
            <br><br>
            <a href="/" style="font-weight: normal; font-size: 0.8rem;">← Back to Storefront</a>
        </div>

        <?php if (!$pdo): ?>
            <div class="demo-credentials">
                <strong>Demo Accounts (Database Offline):</strong><br>
                1. Regular (No Store):<br>
                <code>client_nostore@platform.com</code> / <code>admin123</code><br>
                2. Seller (Has Store):<br>
                <code>client_withstore@platform.com</code> / <code>admin123</code>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>
