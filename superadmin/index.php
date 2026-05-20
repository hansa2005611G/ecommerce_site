<?php
// superadmin/index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Logout handler
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: /superadmin/login.php");
    exit;
}

// Role guard check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: /superadmin/login.php");
    exit;
}

$pdo = null;
$tenants = [];
$errorMsg = null;

try {
    require_once '../includes/config.php';
} catch (\PDOException $e) {
    $pdo = null;
    $errorMsg = $e->getMessage();
}

if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM clients ORDER BY created_at DESC");
        $tenants = $stmt->fetchAll();
    } catch (\PDOException $e) {
        $errorMsg = $e->getMessage();
    }
} else {
    $errorMsg = "Database Connection Offline.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin | Multi-Tenant Platform</title>
    <meta name="description" content="Super administrator dashboard for managing tenant accounts, subdomains, and status.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #07070E;
            --surface-color: #0E0D16;
            --accent-purple: #8B5CF6;
            --accent-glow: rgba(139, 92, 246, 0.15);
            --text-main: #F3F4F6;
            --text-muted: #9CA3AF;
            --success: #10B981;
            --danger: #EF4444;
            --border-color: rgba(255, 255, 255, 0.05);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            min-height: 100vh;
            padding: 3rem 5%;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3rem;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 1.5rem;
        }

        .brand-title h1 {
            font-size: 2.2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #FFF 30%, #C7D2FE 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .brand-title p {
            color: var(--text-muted);
            font-size: 1rem;
            font-weight: 300;
            margin-top: 0.25rem;
        }

        .nav-back {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            text-decoration: none;
            padding: 0.6rem 1.2rem;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .nav-back:hover {
            background: var(--accent-purple);
            box-shadow: 0 4px 15px var(--accent-glow);
        }

        /* Dashboard Overview Grid */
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
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            border-color: rgba(139, 92, 246, 0.3);
            transform: translateY(-2px);
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 0.85rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 0.75rem;
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 700;
        }

        /* Tenants list section */
        .tenants-section {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 2.5rem;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .section-header h2 {
            font-size: 1.4rem;
            font-weight: 600;
        }

        .btn-add {
            background: var(--accent-purple);
            border: none;
            color: #FFF;
            padding: 0.6rem 1.2rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-add:hover {
            opacity: 0.9;
            box-shadow: 0 4px 15px var(--accent-glow);
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            color: var(--text-muted);
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
        }

        td {
            padding: 1.2rem 1rem;
            border-bottom: 1px solid var(--border-color);
            font-size: 0.95rem;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .tenant-name {
            font-weight: 600;
            font-size: 1rem;
        }

        .status-pill {
            display: inline-block;
            padding: 0.25rem 0.65rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-active {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }

        .status-suspended {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
            border: 1px solid rgba(239, 68, 68, 0.2);
        }

        .text-empty {
            color: var(--text-muted);
            font-style: italic;
        }
    </style>
</head>
<body>

    <div class="header">
        <div class="brand-title">
            <h1>Super Admin Dashboard</h1>
            <p>Global management of client tenant stores and databases</p>
        </div>
        <div style="display: flex; gap: 1rem; align-items: center;">
            <a href="/" class="nav-back">Storefront</a>
            <a href="?logout=true" class="nav-back" style="background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.2); color: #EF4444;">Logout</a>
        </div>
    </div>

    <!-- Stats summary -->
    <section class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Tenants</div>
            <div class="stat-number"><?php echo count($tenants); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Active Stores</div>
            <div class="stat-number">
                <?php 
                    $activeCount = 0;
                    foreach ($tenants as $t) {
                        if ($t['status'] === 'active') $activeCount++;
                    }
                    echo $activeCount;
                ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Suspended Stores</div>
            <div class="stat-number"><?php echo count($tenants) - $activeCount; ?></div>
        </div>
    </section>

    <!-- Tenants table -->
    <section class="tenants-section">
        <div class="section-header">
            <h2>Registered Tenant Accounts</h2>
            <button class="btn-add" onclick="alert('Client signup flow is simulated. Add records to the clients table in the database to register new tenants.')">+ Add Tenant</button>
        </div>

        <?php if (isset($errorMsg)): ?>
            <div style="color: var(--danger); border: 1px solid var(--danger); padding: 1rem; border-radius: 12px; margin-bottom: 1.5rem; background: rgba(239,68,68,0.08);">
                Error loading tenants: <?php echo htmlspecialchars($errorMsg); ?>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Store Name</th>
                        <th>Subdomain</th>
                        <th>Custom Domain</th>
                        <th>Status</th>
                        <th>Registered Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tenants)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2rem; color: var(--text-muted);">No tenants found. Make sure database is seeded.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tenants as $tenant): ?>
                            <tr>
                                <td>#<?php echo $tenant['id']; ?></td>
                                <td class="tenant-name"><?php echo htmlspecialchars($tenant['name']); ?></td>
                                <td><code><?php echo htmlspecialchars($tenant['subdomain']); ?>.yourdomain.com</code></td>
                                <td>
                                    <?php if ($tenant['custom_domain']): ?>
                                        <code><?php echo htmlspecialchars($tenant['custom_domain']); ?></code>
                                    <?php else: ?>
                                        <span class="text-empty">None configured</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-pill status-<?php echo $tenant['status']; ?>">
                                        <?php echo $tenant['status']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d H:i', strtotime($tenant['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</body>
</html>
