<?php
// includes/tenant_resolver.php

$pdo = null;
try {
    require_once __DIR__ . '/config.php';
} catch (\PDOException $e) {
    $pdo = null;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentTenant = null;

if ($pdo) {
    // 1. Resolve Tenant via GET parameter or Session
    if (isset($_GET['shop'])) {
        $shopSubdomain = strtolower(trim($_GET['shop']));
        
        try {
            $stmt = $pdo->prepare("SELECT id, name, status FROM clients WHERE subdomain = ? LIMIT 1");
            $stmt->execute([$shopSubdomain]);
            $currentTenant = $stmt->fetch();
            
            if ($currentTenant) {
                $_SESSION['current_tenant'] = $currentTenant;
                $_SESSION['tenant_id'] = $currentTenant['id'];
            } else {
                header("HTTP/1.1 404 Not Found");
                ?>
                <!DOCTYPE html>
                <html lang="en">
                <head>
                    <meta charset="UTF-8">
                    <title>Store Not Found</title>
                    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600&display=swap" rel="stylesheet">
                    <style>
                        body { font-family: 'Outfit', sans-serif; background: #0A0B10; color: #FFF; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
                        .card { background: rgba(255,255,255,0.03); border: 1px solid rgba(239,68,68,0.2); padding: 2.5rem; border-radius: 20px; text-align: center; max-width: 450px; }
                        h1 { color: #EF4444; font-size: 1.8rem; margin-bottom: 1rem; }
                        p { color: #9CA3AF; line-height: 1.5; font-size: 0.95rem; margin-bottom: 1.5rem; }
                        a { color: #6366F1; text-decoration: none; font-weight: 600; }
                    </style>
                </head>
                <body>
                    <div class="card">
                        <h1>Store Not Found</h1>
                        <p>The shop <code><?php echo htmlspecialchars($shopSubdomain); ?></code> could not be found.</p>
                        <a href="/">Return to Marketplace</a>
                    </div>
                </body>
                </html>
                <?php
                exit;
            }
        } catch (\PDOException $e) {
            // Ignore
        }
    } elseif (isset($_SESSION['current_tenant'])) {
        $currentTenant = $_SESSION['current_tenant'];
    }
}

// 2. Enforce status if a tenant context was loaded
if ($currentTenant) {
    if ($currentTenant['status'] === 'suspended') {
        header("HTTP/1.1 403 Forbidden");
        echo "This store has been suspended.";
        exit;
    }
    // Define global constant so future queries are scoped
    define('TENANT_ID', $currentTenant['id']);
}
