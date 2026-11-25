
<?php

$activePage = $activePage ?? "dashboard";

$adminMenu = [

    "dashboard" => [
        "Dashboard",
        "dashboard.php",
        '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>'
    ],

    "customers" => [
        "Customers",
        "users.php",
        '<svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>'
    ],

    "products" => [
        "Products",
        "products.php",
        '<svg viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg>'
    ],

    "categories" => [
        "Categories",
        "categories.php",
        '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>'
    ],

    "stock" => [
        "Stock Management",
        "stock.php",
        '<svg viewBox="0 0 24 24"><path d="M4 5h16M4 10h16M4 15h16M4 20h16"/><path d="M7 3v4M17 8v4M7 13v4"/></svg>'
    ],

    "orders" => [
        "Orders",
        "orders.php",
        '<svg viewBox="0 0 24 24"><path d="M6 3h12l2 4H4l2-4Z"/><path d="M4 7h16v14H4z"/><path d="M9 11h6"/></svg>'
    ],


"messages" => [
    "Contact Messages",
    "contact-messages.php",
    '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>'
],

"profile" => [
    "Admin Profile",
    "profile.php",
    '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>'
]


];

?>

<aside class="admin-sidebar">

    <a href="dashboard.php" class="sidebar-brand">
        STYLE<span>HUB.</span>
        <small>ADMINISTRATION</small>
    </a>

    <div class="sidebar-label">MAIN MENU</div>

    <nav class="sidebar-navigation">

        <?php foreach ($adminMenu as $key => $item): ?>

            <a
                href="<?= htmlspecialchars($item[1], ENT_QUOTES, "UTF-8") ?>"
                class="sidebar-link <?= $activePage === $key ? "active" : "" ?>"
                <?= $activePage === $key ? 'aria-current="page"' : "" ?>
            >

                <span class="sidebar-icon">
                    <?= $item[2] ?>
                </span>

                <span class="sidebar-text">
                    <?= htmlspecialchars($item[0], ENT_QUOTES, "UTF-8") ?>
                </span>

            </a>

        <?php endforeach; ?>

    </nav>

    <div class="sidebar-bottom">

        <a href="../index.php" class="store-link">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M5 12h14M12 5l-7 7 7 7"/>
            </svg>
            <span>View Online Store</span>
        </a>

    </div>

</aside>
