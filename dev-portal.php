<?php
// dev-portal.php
$pdo = null;
$dbError = null;
$clients = [];

try {
    require_once 'includes/config.php';
    if ($pdo) {
        $stmt = $pdo->query("SELECT subdomain, name FROM clients WHERE status = 'active' ORDER BY name ASC");
        $clients = $stmt->fetchAll();
    }
} catch (\PDOException $e) {
    $dbError = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Developer Control Panel | Multi-Tenant E-commerce</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #080911;
            --surface-color: rgba(255, 255, 255, 0.03);
            --border-color: rgba(255, 255, 255, 0.06);
            --accent-color: #8B5CF6;
            --accent-glow: rgba(139, 92, 246, 0.2);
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
            background-image: radial-gradient(circle at 10% 10%, rgba(139, 92, 246, 0.15) 0%, transparent 40%),
                              radial-gradient(circle at 90% 90%, rgba(59, 130, 246, 0.12) 0%, transparent 40%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2rem;
        }

        .container {
            width: 100%;
            max-width: 800px;
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            padding: 3rem 2.5rem;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: 0 10px 45px rgba(0, 0, 0, 0.5);
        }

        header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        header h1 {
            font-size: 2.2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #FFF 40%, var(--accent-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
        }

        header p {
            color: var(--text-muted);
            font-size: 1rem;
        }

        .status-bar {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            margin: 0.5rem 0 2rem;
        }

        .status-bar.online {
            background: rgba(16, 185, 129, 0.08);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #10B981;
        }

        .status-bar.offline {
            background: rgba(239, 68, 68, 0.08);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #EF4444;
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: currentColor;
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2.5rem;
        }

        @media (max-width: 600px) {
            .grid { grid-template-columns: 1fr; }
        }

        .section-box {
            background: rgba(255, 255, 255, 0.01);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 1.5rem;
        }

        .section-box h2 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1.2rem;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            padding-bottom: 0.5rem;
            color: var(--text-main);
        }

        .link-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .link-list a {
            color: #60A5FA;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            transition: color 0.2s;
        }

        .link-list a:hover {
            color: #93C5FD;
            text-decoration: underline;
        }

        .link-list span {
            color: var(--text-muted);
            font-size: 0.85rem;
            display: block;
            margin-top: 0.1rem;
        }

        .credentials-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }

        .credentials-table th, .credentials-table td {
            text-align: left;
            padding: 0.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.04);
        }

        .credentials-table th {
            color: var(--text-muted);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.75rem;
        }

        .credentials-table code {
            background: rgba(255,255,255,0.06);
            padding: 0.1rem 0.3rem;
            border-radius: 4px;
            font-family: monospace;
        }

        .btn-back {
            display: block;
            text-align: center;
            background: rgba(255,255,255,0.04);
            border: 1px solid var(--border-color);
            color: var(--text-main);
            padding: 0.8rem;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.2s;
        }

        .btn-back:hover {
            background: rgba(255,255,255,0.08);
        }
    </style>
</head>
<body>

    <div class="container">
        <header>
            <h1>Developer Control Panel</h1>
            <p>Routes & credentials directory for local sandbox testing</p>
            
            <?php if ($pdo): ?>
                <div class="status-bar online">
                    <span class="dot"></span> Database Connected
                </div>
            <?php else: ?>
                <div class="status-bar offline">
                    <span class="dot"></span> Database Offline (Demo Fallback)
                </div>
            <?php endif; ?>
        </header>

        <div class="grid">
            <div class="section-box">
                <h2>Navigation Routes</h2>
                <ul class="link-list">
                    <li>
                        <a href="/">/ (Main Storefront)</a>
                        <span>Public guest browsing catalog interface.</span>
                    </li>
                    <?php if (empty($clients)): ?>
                        <li>
                            <a href="/?shop=client1">/?shop=client1 (Test Shop Storefront)</a>
                            <span>Launches client1 store custom context.</span>
                        </li>
                    <?php else: ?>
                        <?php foreach ($clients as $client): ?>
                            <li>
                                <a href="/?shop=<?php echo htmlspecialchars($client['subdomain']); ?>">/?shop=<?php echo htmlspecialchars($client['subdomain']); ?> (<?php echo htmlspecialchars($client['name']); ?>)</a>
                                <span>Opens store context for <?php echo htmlspecialchars($client['name']); ?>.</span>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <li>
                        <a href="/?exit=true">/?exit=true (Exit Active Store)</a>
                        <span>Clears resolved tenant sessions.</span>
                    </li>
                    <li>
                        <a href="/client/login.php">/client/login.php</a>
                        <span>Client sign-in screen (General & Sellers).</span>
                    </li>
                    <li>
                        <a href="/client/register.php">/client/register.php</a>
                        <span>Client user registration form.</span>
                    </li>
                    <li>
                        <a href="/client/">/client/</a>
                        <span>Client profile / control panel (Protected).</span>
                    </li>
                    <li>
                        <a href="/client/store.php">/client/store.php</a>
                        <span>Store Manager dashboard (Protected).</span>
                    </li>
                    <li>
                        <a href="/superadmin/login.php">/superadmin/login.php</a>
                        <span>Super Administrator login panel.</span>
                    </li>
                    <li>
                        <a href="/superadmin/">/superadmin/</a>
                        <span>Cross-tenant global platform dashboard (Protected).</span>
                    </li>
                </ul>
            </div>

            <div class="section-box">
                <h2>Testing Credentials</h2>
                <p style="font-size:0.85rem; color:var(--text-muted); margin-bottom: 1rem;">
                    Default seeded accounts available on local database or demo modes:
                </p>
                <table class="credentials-table">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Email</th>
                            <th>Password</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Super Admin</td>
                            <td><code>superadmin@platform.com</code></td>
                            <td><code>admin123</code></td>
                        </tr>
                        <tr>
                            <td>Client (No Store)</td>
                            <td><code>client_nostore@platform.com</code></td>
                            <td><code>admin123</code></td>
                        </tr>
                        <tr>
                            <td>Client (Seller Shop)</td>
                            <td><code>client_withstore@platform.com</code></td>
                            <td><code>admin123</code></td>
                        </tr>
                    </tbody>
                </table>

                <div style="margin-top: 1.5rem; font-size: 0.8rem; line-height: 1.4; color: var(--text-muted); background: rgba(255,255,255,0.02); padding: 0.8rem; border-radius: 8px; border: 1px solid var(--border-color);">
                    <strong>Session Mechanics:</strong><br>
                    Authenticating as a Client stores their <code>client_id</code> in <code>$_SESSION['tenant_id']</code> if they own a shop. This value resolves their storefront context and redirects them to the Store Manager.
                </div>
            </div>
        </div>

        <a href="/" class="btn-back">← Go to Main Storefront</a>
    </div>

</body>
</html>
