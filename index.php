<?php
// index.php
require_once 'includes/tenent_resolver.php';

// Handle exiting a specific store context
if (isset($_GET['exit'])) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    unset($_SESSION['current_tenant']);
    unset($_SESSION['tenant_id']);
    header("Location: /");
    exit;
}

$isTenantMode = ($currentTenant !== null);
$storeName = $isTenantMode ? $currentTenant['name'] : "Global Marketplace";
$storeTagline = $isTenantMode 
    ? "Welcome to our curated client storefront. Scoped Tenant ID: " . TENANT_ID
    : "Discover premium products from hundreds of independent brands.";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($storeName); ?> | Shop Online</title>
    <meta name="description" content="Shop the best goods online at <?php echo htmlspecialchars($storeName); ?>.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color: #0A0B10;
            --surface-color: #12131A;
            --accent-pink: #EC4899;
            --accent-blue: #3B82F6;
            --accent-color: <?php echo $isTenantMode ? 'var(--accent-pink)' : 'var(--accent-blue)'; ?>;
            --accent-glow: <?php echo $isTenantMode ? 'rgba(236, 72, 153, 0.15)' : 'rgba(59, 130, 246, 0.15)'; ?>;
            --text-primary: #F9FAFB;
            --text-secondary: #9CA3AF;
            --border-color: rgba(255, 255, 255, 0.05);
            --radius-lg: 16px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-color);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        header {
            background-color: rgba(18, 19, 26, 0.85);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-color);
            padding: 1.2rem 6%;
            position: sticky;
            top: 0;
            z-index: 100;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--text-primary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            letter-spacing: -0.02em;
        }

        .logo span {
            background: linear-gradient(135deg, var(--accent-color), #8B5CF6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        nav {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        nav a {
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        nav a:hover {
            color: var(--accent-color);
        }

        .btn-portal {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            padding: 0.5rem 1.2rem;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-portal:hover {
            background: var(--accent-color);
            border-color: var(--accent-color);
            box-shadow: 0 4px 15px var(--accent-glow);
        }

        .hero {
            padding: 6rem 6% 4rem;
            text-align: center;
            position: relative;
        }

        .hero::before {
            content: '';
            position: absolute;
            width: 400px;
            height: 400px;
            background: var(--accent-color);
            filter: blur(160px);
            opacity: 0.12;
            top: 10%;
            left: 50%;
            transform: translateX(-50%);
            z-index: 0;
        }

        .hero-tag {
            background: <?php echo $isTenantMode ? 'rgba(236, 72, 153, 0.1)' : 'rgba(59, 130, 246, 0.1)'; ?>;
            color: var(--accent-color);
            border: 1px solid <?php echo $isTenantMode ? 'rgba(236, 72, 153, 0.2)' : 'rgba(59, 130, 246, 0.2)'; ?>;
            padding: 0.4rem 1.1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            display: inline-block;
            margin-bottom: 1.5rem;
            position: relative;
            z-index: 10;
        }

        .hero h1 {
            font-size: 3.2rem;
            font-weight: 800;
            margin-bottom: 1rem;
            line-height: 1.15;
            letter-spacing: -0.02em;
            position: relative;
            z-index: 10;
        }

        .hero p {
            font-size: 1.15rem;
            color: var(--text-secondary);
            max-width: 600px;
            margin: 0 auto;
            font-weight: 300;
            position: relative;
            z-index: 10;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            width: 88%;
            padding: 2rem 0 6rem;
            flex-grow: 1;
        }

        .section-title {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 2.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            letter-spacing: -0.01em;
        }

        .section-title::after {
            content: '';
            flex-grow: 1;
            height: 1px;
            background: var(--border-color);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
        }

        .product-card {
            background: var(--surface-color);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            flex-direction: column;
        }

        .product-card:hover {
            transform: translateY(-6px);
            border-color: var(--accent-color);
            box-shadow: 0 12px 30px var(--accent-glow);
        }

        .product-image {
            height: 240px;
            background: linear-gradient(135deg, #161722 0%, #1D1F2D 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .product-image svg {
            width: 54px;
            height: 54px;
            stroke: rgba(255, 255, 255, 0.08);
            stroke-width: 1.5;
            fill: none;
        }

        .badge-store {
            position: absolute;
            top: 1rem;
            left: 1rem;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid var(--border-color);
            color: var(--text-secondary);
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.3rem 0.7rem;
            border-radius: 8px;
        }

        .product-details {
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
            justify-content: space-between;
        }

        .product-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .product-desc {
            font-size: 0.9rem;
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
            line-height: 1.5;
        }

        .product-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
        }

        .product-price {
            font-size: 1.25rem;
            font-weight: 700;
        }

        .btn-buy {
            background: transparent;
            border: 1px solid var(--accent-color);
            color: var(--accent-color);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-buy:hover {
            background: var(--accent-color);
            color: #FFF;
        }

        footer {
            background: #101118;
            border-top: 1px solid var(--border-color);
            padding: 3rem 6%;
            text-align: center;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        footer a {
            color: var(--text-primary);
            text-decoration: none;
            font-weight: 500;
        }

        footer a:hover {
            color: var(--accent-color);
        }
    </style>
</head>
<body>

    <header>
        <a href="/" class="logo">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="url(#logoGrad)" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <defs>
                    <linearGradient id="logoGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="<?php echo $isTenantMode ? '#EC4899' : '#3B82F6'; ?>" />
                        <stop offset="100%" stop-color="#8B5CF6" />
                    </linearGradient>
                </defs>
                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <path d="M16 10a4 4 0 0 1-8 0"></path>
            </svg>
            <span><?php echo htmlspecialchars($storeName); ?></span>
        </a>
        <nav>
            <a href="/">Marketplace</a>
            <?php if ($isTenantMode): ?>
                <a href="?exit=true" style="color: var(--accent-pink);">Exit Store</a>
            <?php endif; ?>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'client'): ?>
                <a href="/client/" class="btn-portal">My Account</a>
            <?php else: ?>
                <a href="ecommerce_site/client/login.php" class="btn-portal">Sign In</a>
            <?php endif; ?>
        </nav>
    </header>

    <section class="hero">
        <span class="hero-tag"><?php echo $isTenantMode ? "Active Tenant Store" : "Unified E-commerce Platform"; ?></span>
        <h1>Welcome to <?php echo htmlspecialchars($storeName); ?></h1>
        <p><?php echo htmlspecialchars($storeTagline); ?></p>
    </section>

    <div class="container">
        <h2 class="section-title">
            <?php echo $isTenantMode ? "Products in Store" : "Featured Global Goods"; ?>
        </h2>
        
        <div class="products-grid">
            <?php if (!$isTenantMode): ?>
                <!-- Global Product 1 -->
                <div class="product-card">
                    <div class="product-image">
                        <span class="badge-store">Test Shop</span>
                        <svg viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"></rect></svg>
                    </div>
                    <div class="product-details">
                        <div>
                            <h3 class="product-title">Minimalist Tech Bag</h3>
                            <p class="product-desc">Waterproof modular backpack designed for daily tech commutes.</p>
                        </div>
                        <div class="product-footer">
                            <span class="product-price">$120.00</span>
                            <button class="btn-buy">Add to Cart</button>
                        </div>
                    </div>
                </div>

                <!-- Global Product 2 -->
                <div class="product-card">
                    <div class="product-image">
                        <span class="badge-store">Tech Store</span>
                        <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"></path></svg>
                    </div>
                    <div class="product-details">
                        <div>
                            <h3 class="product-title">Wireless Ergonomic Mouse</h3>
                            <p class="product-desc">Advanced precision tracking with custom programmable mechanical buttons.</p>
                        </div>
                        <div class="product-footer">
                            <span class="product-price">$89.00</span>
                            <button class="btn-buy">Add to Cart</button>
                        </div>
                    </div>
                </div>

                <!-- Global Product 3 -->
                <div class="product-card">
                    <div class="product-image">
                        <span class="badge-store">Lifestyle Co.</span>
                        <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect></svg>
                    </div>
                    <div class="product-details">
                        <div>
                            <h3 class="product-title">Studio Ambient Light</h3>
                            <p class="product-desc">RGB color-changing light bar with dynamic audio synchronization.</p>
                        </div>
                        <div class="product-footer">
                            <span class="product-price">$45.00</span>
                            <button class="btn-buy">Add to Cart</button>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Tenant Scoped Product 1 -->
                <div class="product-card">
                    <div class="product-image">
                        <svg viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"></rect></svg>
                    </div>
                    <div class="product-details">
                        <div>
                            <h3 class="product-title">Minimalist Tech Bag</h3>
                            <p class="product-desc">Waterproof modular backpack designed for daily tech commutes.</p>
                        </div>
                        <div class="product-footer">
                            <span class="product-price">$120.00</span>
                            <button class="btn-buy">Add to Cart</button>
                        </div>
                    </div>
                </div>
                
                <!-- Tenant Scoped Product 2 -->
                <div class="product-card">
                    <div class="product-image">
                        <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"></path></svg>
                    </div>
                    <div class="product-details">
                        <div>
                            <h3 class="product-title">Studio Ambient Light</h3>
                            <p class="product-desc">RGB color-changing light bar with dynamic audio synchronization.</p>
                        </div>
                        <div class="product-footer">
                            <span class="product-price">$45.00</span>
                            <button class="btn-buy">Add to Cart</button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($storeName); ?>. Powered by SaaS Platform.</p>
        <p style="margin-top: 0.5rem; font-size: 0.8rem; color: #555;"><a href="/dev-portal.php">Launch Dev Navigation Panel</a></p>
    </footer>

</body>
</html>
