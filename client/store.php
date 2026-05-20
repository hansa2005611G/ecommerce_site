<?php
// client/store.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auth Role Guard
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'client') {
    header("Location: /client/login.php");
    exit;
}

// Handle simulation of launching/creating a store
if (isset($_GET['create_demo_store'])) {
    $_SESSION['tenant_id'] = 2;
    $_SESSION['current_tenant'] = [
        'id' => 2,
        'name' => 'NovaTech Digital',
        'subdomain' => 'novatech',
        'status' => 'active'
    ];
    header("Location: /client/store.php");
    exit;
}

// Redirect back if user does not have a store registered
if (empty($_SESSION['tenant_id'])) {
    header("Location: /client/index.php");
    exit;
}

$pdo = null;
$errorMsg = null;
$successMsg = null;

try {
    require_once '../includes/config.php';
} catch (\PDOException $e) {
    $pdo = null;
}

$currentTenant = $_SESSION['current_tenant'];

// Handle Settings Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    $newName = trim($_POST['store_name'] ?? '');
    $newSubdomain = strtolower(trim($_POST['store_subdomain'] ?? ''));
    $newSubdomain = preg_replace('/[^a-z0-9\-]/', '', $newSubdomain);

    if (empty($newName) || empty($newSubdomain)) {
        $errorMsg = "Store Name and Subdomain cannot be empty.";
    } else {
        if ($pdo) {
            try {
                // Check if subdomain is taken by another client
                $stmtCheck = $pdo->prepare("SELECT id FROM clients WHERE subdomain = ? AND id != ? LIMIT 1");
                $stmtCheck->execute([$newSubdomain, $_SESSION['tenant_id']]);
                if ($stmtCheck->fetch()) {
                    $errorMsg = "The subdomain slug '$newSubdomain' is already taken.";
                } else {
                    $stmtUpdate = $pdo->prepare("UPDATE clients SET name = ?, subdomain = ? WHERE id = ?");
                    $stmtUpdate->execute([$newName, $newSubdomain, $_SESSION['tenant_id']]);
                    
                    // Refresh session data
                    $stmtGet = $pdo->prepare("SELECT * FROM clients WHERE id = ? LIMIT 1");
                    $stmtGet->execute([$_SESSION['tenant_id']]);
                    $currentTenant = $stmtGet->fetch();
                    $_SESSION['current_tenant'] = $currentTenant;
                    $successMsg = "Storefront configuration updated successfully.";
                }
            } catch (\PDOException $e) {
                $errorMsg = "Database error: " . $e->getMessage();
            }
        } else {
            // Simulated offline update
            $currentTenant['name'] = $newName;
            $currentTenant['subdomain'] = $newSubdomain;
            $_SESSION['current_tenant'] = $currentTenant;
            $successMsg = "Configuration saved (Offline Simulated Mode).";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store Manager | <?php echo htmlspecialchars($currentTenant['name']); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #060713;
            --surface-color: rgba(255, 255, 255, 0.02);
            --surface-accent: rgba(255, 255, 255, 0.04);
            --accent-primary: #10B981;
            --accent-glow: rgba(16, 185, 129, 0.2);
            --text-main: #F3F4F6;
            --text-secondary: #9CA3AF;
            --border-color: rgba(255, 255, 255, 0.06);
            --danger-color: #EF4444;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-color);
            background-image: radial-gradient(circle at 80% 20%, rgba(16, 185, 129, 0.08) 0%, transparent 50%),
                              radial-gradient(circle at 20% 80%, rgba(99, 102, 241, 0.06) 0%, transparent 50%);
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

        .brand span {
            background: linear-gradient(135deg, var(--accent-primary), #3B82F6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 1.5rem;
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

        .btn-view-store {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--accent-primary);
            border: none;
            color: #FFF;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-view-store:hover {
            box-shadow: 0 0 12px var(--accent-glow);
            opacity: 0.9;
        }

        .container {
            max-width: 1200px;
            width: 100%;
            margin: 2.5rem auto;
            padding: 0 2rem;
            flex-grow: 1;
        }

        .store-header-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
        }

        .store-title h1 {
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 0.4rem;
        }

        .store-title p {
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .status-badge {
            background: rgba(16, 185, 129, 0.1);
            color: var(--accent-primary);
            border: 1px solid rgba(16, 185, 129, 0.2);
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .stat-label {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-secondary);
            font-weight: 600;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
        }

        .stat-trend {
            font-size: 0.8rem;
            color: var(--accent-primary);
        }

        /* Layout Main Grid */
        .layout-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2.5rem;
        }

        @media (max-width: 900px) {
            .layout-grid {
                grid-template-columns: 1fr;
            }
        }

        .card {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .card h2 {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        /* Tables styling */
        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.9rem;
        }

        th {
            padding: 1rem;
            color: var(--text-secondary);
            border-bottom: 1px solid var(--border-color);
            font-weight: 600;
        }

        td {
            padding: 1.2rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.03);
            color: var(--text-main);
        }

        .badge {
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge.shipped {
            background: rgba(59, 130, 246, 0.1);
            color: #3B82F6;
        }

        .badge.processing {
            background: rgba(16, 185, 129, 0.1);
            color: var(--accent-primary);
        }

        .badge.pending {
            background: rgba(245, 158, 11, 0.1);
            color: #F59E0B;
        }

        /* Settings Form */
        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
        }

        .form-group input {
            width: 100%;
            padding: 0.8rem 1.1rem;
            border-radius: 10px;
            background: rgba(255,255,255,0.03);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            font-family: inherit;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--accent-primary);
            box-shadow: 0 0 10px var(--accent-glow);
        }

        .btn-submit {
            background: var(--accent-primary);
            border: none;
            color: #FFF;
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: opacity 0.2s ease;
        }

        .btn-submit:hover {
            opacity: 0.9;
        }

        .alert {
            padding: 0.8rem 1.2rem;
            border-radius: 10px;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }

        .alert.error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #EF4444;
        }

        .alert.success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: var(--accent-primary);
        }
    </style>
</head>
<body>

    <header>
        <a href="/client/" class="brand">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="9"></rect>
                <rect x="14" y="3" width="7" height="5"></rect>
                <rect x="14" y="12" width="7" height="9"></rect>
                <rect x="3" y="16" width="7" height="5"></rect>
            </svg>
            <span>Store<span>Manager</span></span>
        </a>
        <nav class="nav-actions">
            <a href="/client/" class="nav-link">Account Panel</a>
            <a href="/?shop=<?php echo htmlspecialchars($currentTenant['subdomain']); ?>" target="_blank" class="btn-view-store">
                View Storefront ↗
            </a>
        </nav>
    </header>

    <div class="container">
        
        <?php if ($errorMsg): ?>
            <div class="alert error"><?php echo htmlspecialchars($errorMsg); ?></div>
        <?php endif; ?>
        
        <?php if ($successMsg): ?>
            <div class="alert success"><?php echo htmlspecialchars($successMsg); ?></div>
        <?php endif; ?>

        <div class="store-header-info">
            <div class="store-title">
                <h1><?php echo htmlspecialchars($currentTenant['name']); ?></h1>
                <p>Subdomain: <code><?php echo htmlspecialchars($currentTenant['subdomain']); ?>.platform.com</code></p>
            </div>
            <div class="status-badge">Active Store</div>
        </div>

        <!-- Dashboard Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-label">Monthly Revenue</span>
                <span class="stat-value">$1,894.20</span>
                <span class="stat-trend">+14% vs last month</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Total Orders</span>
                <span class="stat-value">27</span>
                <span class="stat-trend">+5% vs last month</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Store Products</span>
                <span class="stat-value">8 Items</span>
                <span class="stat-trend">Catalog Healthy</span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Visitors</span>
                <span class="stat-value">1,402</span>
                <span class="stat-trend">+22% traffic boost</span>
            </div>
        </div>

        <!-- Main Workspace Grid -->
        <div class="layout-grid">
            
            <div>
                <!-- Orders Card -->
                <div class="card">
                    <h2>
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                        Recent Store Orders
                    </h2>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>#ORD-9021</code></td>
                                    <td>alex@gmail.com</td>
                                    <td>$249.99</td>
                                    <td><span class="badge shipped">Shipped</span></td>
                                </tr>
                                <tr>
                                    <td><code>#ORD-9020</code></td>
                                    <td>lisa.m@outlook.com</td>
                                    <td>$45.00</td>
                                    <td><span class="badge processing">Processing</span></td>
                                </tr>
                                <tr>
                                    <td><code>#ORD-9019</code></td>
                                    <td>david_k@apple.com</td>
                                    <td>$120.50</td>
                                    <td><span class="badge pending">Pending</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Products Catalog Card -->
                <div class="card">
                    <h2>
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
                        Product Catalog
                    </h2>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Product Name</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>1</td>
                                    <td>Wireless Over-Ear Headphones</td>
                                    <td>$149.99</td>
                                    <td>12 units</td>
                                </tr>
                                <tr>
                                    <td>2</td>
                                    <td>Mechanical RGB Keyboard</td>
                                    <td>$89.50</td>
                                    <td>4 units</td>
                                </tr>
                                <tr>
                                    <td>3</td>
                                    <td>Ergonomic Office Mouse</td>
                                    <td>$59.00</td>
                                    <td>18 units</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Settings Sidebar Column -->
            <div>
                <div class="card">
                    <h2>
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"></path><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                        Store Settings
                    </h2>
                    <form method="POST">
                        <input type="hidden" name="update_settings" value="1">
                        
                        <div class="form-group">
                            <label for="store_name">Store Name</label>
                            <input type="text" id="store_name" name="store_name" value="<?php echo htmlspecialchars($currentTenant['name']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="store_subdomain">Subdomain Slug</label>
                            <input type="text" id="store_subdomain" name="store_subdomain" value="<?php echo htmlspecialchars($currentTenant['subdomain']); ?>" required>
                        </div>

                        <button type="submit" class="btn-submit">Save Settings</button>
                    </form>
                </div>
            </div>

        </div>

    </div>

</body>
</html>
