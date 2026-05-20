<?php
// client/index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Logout handler
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: /client/login.php");
    exit;
}

// Auth Role Guard
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'client') {
    header("Location: /client/login.php");
    exit;
}

$hasStore = !empty($_SESSION['tenant_id']);
$currentTenant = $_SESSION['current_tenant'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Account | Multi-Tenant Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #080711;
            --surface-color: rgba(255, 255, 255, 0.02);
            --surface-accent: rgba(255, 255, 255, 0.04);
            --accent-primary: #3B82F6;
            --accent-glow: rgba(59, 130, 246, 0.2);
            --text-main: #F3F4F6;
            --text-secondary: #9CA3AF;
            --border-color: rgba(255, 255, 255, 0.06);
            --success-color: #10B981;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-color);
            background-image: radial-gradient(circle at 80% 20%, rgba(59, 130, 246, 0.1) 0%, transparent 50%),
                              radial-gradient(circle at 20% 80%, rgba(139, 92, 246, 0.08) 0%, transparent 50%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            padding: 1.5rem 6%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-color);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: #FFF;
            text-decoration: none;
            font-size: 1.25rem;
            font-weight: 700;
        }

        .brand svg {
            stroke: var(--accent-primary);
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 1.25rem;
        }

        .nav-link {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .nav-link:hover {
            color: #FFF;
        }

        .btn-store-manager {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: var(--success-color);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-store-manager:hover {
            background: var(--success-color);
            color: #FFF;
            box-shadow: 0 0 10px rgba(16, 185, 129, 0.2);
        }

        .btn-logout {
            color: #EF4444;
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.15);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .btn-logout:hover {
            background: #EF4444;
            color: #FFF;
        }

        .container {
            max-width: 1000px;
            width: 100%;
            margin: 3rem auto;
            padding: 0 2rem;
            flex-grow: 1;
        }

        .welcome-section {
            margin-bottom: 3rem;
        }

        .welcome-section h1 {
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
        }

        .welcome-section p {
            color: var(--text-secondary);
        }

        .grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2.5rem;
        }

        @media (max-width: 850px) {
            .grid {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2rem;
            backdrop-filter: blur(10px);
        }

        .card h2 {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .card h2 svg {
            width: 22px;
            height: 22px;
            stroke: var(--accent-primary);
        }

        .features-list {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
        }

        @media (max-width: 600px) {
            .features-list {
                grid-template-columns: 1fr;
            }
        }

        .feature-button {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: var(--surface-accent);
            border: 1px solid var(--border-color);
            padding: 1.2rem;
            border-radius: 12px;
            text-decoration: none;
            color: var(--text-main);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .feature-button:hover {
            border-color: var(--accent-primary);
            background: rgba(59, 130, 246, 0.05);
            transform: translateY(-2px);
        }

        .feature-button svg {
            width: 24px;
            height: 24px;
            stroke: var(--accent-primary);
            stroke-width: 2;
            fill: none;
            flex-shrink: 0;
        }

        .feature-info h3 {
            font-size: 0.95rem;
            font-weight: 600;
            margin-bottom: 0.2rem;
        }

        .feature-info p {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .store-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            border-color: rgba(59, 130, 246, 0.2);
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.03) 0%, rgba(139, 92, 246, 0.03) 100%);
        }

        .store-card.has-store {
            border-color: rgba(16, 185, 129, 0.2);
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.03) 0%, rgba(59, 130, 246, 0.03) 100%);
        }

        .store-header {
            margin-bottom: 1.5rem;
        }

        .store-header h3 {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .store-header p {
            font-size: 0.85rem;
            color: var(--text-secondary);
            line-height: 1.5;
        }

        .btn-action {
            display: block;
            width: 100%;
            text-align: center;
            background: var(--accent-primary);
            color: #FFF;
            padding: 0.85rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.95rem;
            text-decoration: none;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
            margin-top: 1rem;
        }

        .btn-action:hover {
            box-shadow: 0 4px 15px var(--accent-glow);
            opacity: 0.95;
        }

        .btn-action.success {
            background: var(--success-color);
        }

        .btn-action.success:hover {
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.2);
        }
    </style>
</head>
<body>

    <header>
        <a href="/" class="brand">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <path d="M16 10a4 4 0 0 1-8 0"></path>
            </svg>
            <span>Global Marketplace</span>
        </a>
        <nav class="nav-actions">
            <a href="/" class="nav-link">Browse Marketplace</a>
            <?php if ($hasStore): ?>
                <a href="/client/store.php" class="btn-store-manager" title="Manage Shop Catalog">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect><rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect></svg>
                    Store Manager
                </a>
            <?php endif; ?>
            <a href="?logout=true" class="btn-logout">Logout</a>
        </nav>
    </header>

    <div class="container">
        <div class="welcome-section">
            <h1>Hello, Client!</h1>
            <p>Email: <code><?php echo htmlspecialchars($_SESSION['user_id'] === 777 ? 'client_nostore@platform.com' : ($_SESSION['user_id'] === 888 ? 'client_withstore@platform.com' : 'authenticated_user')); ?></code></p>
        </div>

        <div class="grid">
            <div class="card">
                <h2>
                    <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    Account Controls
                </h2>
                
                <div class="features-list">
                    <div class="feature-button">
                        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        <div class="feature-info">
                            <h3>Account Profile</h3>
                            <p>Manage personal details</p>
                        </div>
                    </div>
                    
                    <div class="feature-button">
                        <svg viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                        <div class="feature-info">
                            <h3>Purchase History</h3>
                            <p>Review orders & invoices</p>
                        </div>
                    </div>

                    <div class="feature-button">
                        <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                        <div class="feature-info">
                            <h3>Payment Methods</h3>
                            <p>Update saved credit cards</p>
                        </div>
                    </div>

                    <div class="feature-button">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                        <div class="feature-info">
                            <h3>Security Settings</h3>
                            <p>Reset passwords & 2FA</p>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <?php if ($hasStore): ?>
                    <div class="card store-card has-store">
                        <div class="store-header">
                            <span style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: var(--success-color); letter-spacing: 0.05em; display: block; margin-bottom: 0.5rem;">Seller Level Active</span>
                            <h3><?php echo htmlspecialchars($currentTenant['name']); ?></h3>
                            <p>Your online store subdomain is live at <code><?php echo htmlspecialchars($currentTenant['subdomain']); ?>.platform.com</code>. Manage products, settings, and check customer orders.</p>
                        </div>
                        <a href="/client/store.php" class="btn-action success">Enter Store Manager</a>
                    </div>
                <?php else: ?>
                    <div class="card store-card">
                        <div class="store-header">
                            <span style="font-size: 0.75rem; text-transform: uppercase; font-weight: 700; color: var(--accent-primary); letter-spacing: 0.05em; display: block; margin-bottom: 0.5rem;">Sell Products</span>
                            <h3>Open a Shop</h3>
                            <p>Become a merchant seller on Global Marketplace. Create a custom subdomain, upload catalogs, and list goods globally.</p>
                        </div>
                        <form method="GET" action="/client/store.php">
                            <!-- Hidden flag to simulate creating a store during demo -->
                            <input type="hidden" name="create_demo_store" value="1">
                            <button type="submit" class="btn-action">Launch Your Store</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</body>
</html>
