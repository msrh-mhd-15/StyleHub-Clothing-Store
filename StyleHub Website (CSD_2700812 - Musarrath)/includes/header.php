
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? "StyleHub | Modern Fashion";
$currentPage = basename($_SERVER["PHP_SELF"]);

$isLoggedIn = !empty($_SESSION["user_id"]);

if ($isLoggedIn && empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$cartCount = 0;

if (isset($_SESSION["cart"]) && is_array($_SESSION["cart"])) {
    foreach ($_SESSION["cart"] as $item) {
        $cartCount += (int)($item["quantity"] ?? 0);
    }
}

function navActive($file, $currentPage) {
    return $file === $currentPage ? "active" : "";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="Discover modern fashion, clothing and accessories at StyleHub. Find your style with our latest collections.">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, "UTF-8") ?></title>

    <link rel="stylesheet" href="/StyleHub%20PHP/assets/css/style.css">

    <!-- StyleHub Google Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>

<div class="announcement-bar">
    <p>NEW SEASON, NEW STYLE - DISCOVER THE LATEST COLLECTION</p>
</div>

<header class="site-header">
    <div class="header-container">

        <a href="index.php" class="brand" aria-label="StyleHub Home">
            <span class="brand-name">STYLE<span>HUB.</span></span>
            <span class="brand-caption">YOUR STYLE. YOUR STORY.</span>
        </a>

        <button class="menu-toggle"
                id="menuToggle"
                aria-label="Open navigation menu"
                aria-expanded="false"
                aria-controls="mainNavigation">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <nav class="main-navigation" id="mainNavigation">
            <a href="index.php" class="<?= navActive('index.php', $currentPage) ?>">Home</a>

            <a href="about.php" class="<?= navActive('about.php', $currentPage) ?>">About</a>

            <a href="products.php" class="<?= navActive('products.php', $currentPage) ?>">Shop</a>

            <a href="gallery.php" class="<?= navActive('gallery.php', $currentPage) ?>">Gallery</a>

            <a href="contact.php" class="<?= navActive('contact.php', $currentPage) ?>">Contact</a>
        </nav>

        
<div class="header-actions">


<a href="/StyleHub%20PHP/admin/login.php"
   class="admin-header-link"
   aria-label="Administrator login">


    <svg class="admin-link-icon"
         xmlns="http://www.w3.org/2000/svg"
         width="15"
         height="15"
         viewBox="0 0 24 24"
         fill="none"
         stroke="#2E7D32"
         stroke-width="1.8"
         stroke-linecap="round"
         stroke-linejoin="round"
         aria-hidden="true">

        <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/>
        <rect x="9" y="10" width="6" height="5" rx="1"/>
        <path d="M10 10V8a2 2 0 0 1 4 0v2"/>

    </svg>

</a>


    <?php if ($isLoggedIn): ?>

        <a href="profile.php" class="account-link" aria-label="My account">
            <svg class="action-icon" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="8" r="4"/>
                <path d="M4 21a8 8 0 0 1 16 0"/>
            </svg>
            <span>My Account</span>
        </a>

    <?php else: ?>

        <a href="login.php" class="account-link" aria-label="Sign in">
            <svg class="action-icon" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="8" r="4"/>
                <path d="M4 21a8 8 0 0 1 16 0"/>
            </svg>
            <span>Account</span>
        </a>

    <?php endif; ?>

    <a href="cart.php" class="cart-link" aria-label="Shopping cart">
        <svg class="action-icon" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M3 3h2l2.2 12.2a2 2 0 0 0 2 1.8h9.5a2 2 0 0 0 1.9-1.5L22 8H6"/>
            <circle cx="10" cy="21" r="1"/>
            <circle cx="18" cy="21" r="1"/>
        </svg>
        <span>Cart</span>
        <span class="cart-count"><?= $cartCount ?></span>
    </a>
</div>

</header>

<main class="main-content">
