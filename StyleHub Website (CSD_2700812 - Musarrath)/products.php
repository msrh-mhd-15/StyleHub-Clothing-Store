
<?php

$pageTitle = "Shop All Products | StyleHub";

// Connect to database
require_once "config/database.php";

// ------------------------------------------
// GET ALL CATEGORIES
// ------------------------------------------

$categories = [];

$categoryResult = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_id ASC"
);

while ($category = $categoryResult->fetch_assoc()) {
    $categories[] = $category;
}

// ------------------------------------------
// READ FILTERS
// ------------------------------------------

$search = trim($_GET["search"] ?? "");
$sort = $_GET["sort"] ?? "featured";

$selectedCategoryId = 0;

// Support category links from the Home page,
// for example products.php?category=women

$categorySlug = strtolower(trim($_GET["category"] ?? ""));

if ($categorySlug !== "") {

    foreach ($categories as $category) {

        $slug = strtolower(
            str_replace(" ", "-", trim($category["category_name"]))
        );

        if ($slug === $categorySlug) {
            $selectedCategoryId = (int)$category["category_id"];
            break;
        }
    }
}

// Support the category dropdown filter
if (isset($_GET["category_id"])) {

    $requestedCategoryId = filter_var(
        $_GET["category_id"],
        FILTER_VALIDATE_INT
    );

    if ($requestedCategoryId !== false && $requestedCategoryId !== null) {
        $selectedCategoryId = (int)$requestedCategoryId;
    }
}

// ------------------------------------------
// BUILD SECURE SQL FILTERS
// ------------------------------------------

$whereConditions = ["p.is_active = 1"];

$params = [];
$types = "";

if ($search !== "") {

    $whereConditions[] = "
        (
            p.product_name LIKE ?
            OR p.description LIKE ?
        )
    ";

    $searchTerm = "%" . $search . "%";

    $params[] = $searchTerm;
    $params[] = $searchTerm;

    $types .= "ss";
}

if ($selectedCategoryId > 0) {

    $whereConditions[] = "p.category_id = ?";

    $params[] = $selectedCategoryId;

    $types .= "i";
}

$whereSQL = implode(" AND ", $whereConditions);

// ------------------------------------------
// SORTING
// ------------------------------------------

$sortOptions = [
    "featured"  => "p.is_featured DESC, p.created_at DESC",
    "newest"    => "p.created_at DESC",
    "price_low" => "p.base_price ASC",
    "price_high"=> "p.base_price DESC",
    "name"      => "p.product_name ASC"
];

if (!array_key_exists($sort, $sortOptions)) {
    $sort = "featured";
}

$orderSQL = $sortOptions[$sort];

// ------------------------------------------
// RETRIEVE PRODUCTS AND THEIR IMAGES
// ------------------------------------------

$sql = "
    SELECT
        p.product_id,
        p.category_id,
        p.product_name,
        p.description,
        p.base_price,
        p.is_featured,
        c.category_name,

        (
            SELECT pi.image_path
            FROM product_images pi
            WHERE pi.product_id = p.product_id
            ORDER BY
                pi.is_primary DESC,
                pi.display_order ASC,
                pi.image_id ASC
            LIMIT 1
        ) AS image_path,

        (
            SELECT pi.alt_text
            FROM product_images pi
            WHERE pi.product_id = p.product_id
            ORDER BY
                pi.is_primary DESC,
                pi.display_order ASC,
                pi.image_id ASC
            LIMIT 1
        ) AS image_alt

    FROM products p

    INNER JOIN categories c
        ON p.category_id = c.category_id

    WHERE $whereSQL

    ORDER BY $orderSQL
";

$stmt = $conn->prepare($sql);

// Bind user-provided values securely
if (!empty($params)) {

    $bindValues = [$types];

    foreach ($params as $key => $value) {
        $bindValues[] = &$params[$key];
    }

    call_user_func_array(
        [$stmt, "bind_param"],
        $bindValues
    );
}

$stmt->execute();

$result = $stmt->get_result();

$products = $result->fetch_all(MYSQLI_ASSOC);

$productCount = count($products);

// ------------------------------------------
// CATEGORY FALLBACK IMAGES
// Used when no product image exists in MySQL
// ------------------------------------------

$fallbackImages = [
    1 => "https://images.unsplash.com/photo-1521572163474-6864f9cf17ab?auto=format&fit=crop&w=800&q=85",

    2 => "https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=800&q=85",

    3 => "https://images.unsplash.com/photo-1519238263530-99bdd11df2ea?auto=format&fit=crop&w=800&q=85",

    4 => "https://images.unsplash.com/photo-1548036328-c9fa89d128fa?auto=format&fit=crop&w=800&q=85"
];

// ------------------------------------------
// DISPLAY HEADER
// ------------------------------------------

require_once "includes/header.php";

?>

<!-- ======================================
     PRODUCTS HERO
====================================== -->


<section class="products-hero">

    <div class="products-hero-content">

        <span class="products-eyebrow">
            DISCOVER YOUR NEXT FAVOURITE
        </span>

        <h1>
            Find your<br>
            <em>everyday style.</em>
        </h1>

        <p>
            Explore our clothing and accessories collection.
            Discover styles for every personality and occasion.
        </p>

    </div>

    <div class="products-hero-image">

        <img
            src="https://thumbs.dreamstime.com/b/stunning-young-woman-stylish-pink-cocktail-dress-posing-against-vibrant-pink-background-attractive-blonde-woman-wearing-420293340.jpg"
            alt="Modern women's fashion editorial photography"
        >

        <div class="products-hero-image-caption">
            <span>STYLEHUB COLLECTION</span>
            <span>01 / SHOP</span>
        </div>

    </div>

</section>



<!-- ======================================
     PRODUCT CATALOGUE
====================================== -->

<section class="products-section">

    <div class="products-top-heading">

        <div>
            <span class="products-eyebrow">THE STYLEHUB STORE</span>

            <h2>Explore our collection</h2>

            <p>
                Find pieces that fit your style and everyday life.
            </p>
        </div>

       <div class="products-total">
    <svg class="products-total-icon"
         viewBox="0 0 48 48"
         fill="none"
         xmlns="http://www.w3.org/2000/svg"
         aria-hidden="true">

        <path d="M16 8L7 14L12 23L17 20V40H31V20L36 23L41 14L32 8C30 12 18 12 16 8Z"
              stroke="currentColor"
              stroke-width="2.8"
              stroke-linecap="round"
              stroke-linejoin="round"/>
    </svg>

    <div class="products-total-divider"></div>

    <div class="products-total-text">
        <strong><?= $productCount ?></strong>
        <span>PRODUCTS FOUND</span>
    </div>
</div>

    </div>


    <!-- SEARCH AND FILTER FORM -->

    <form method="GET" action="products.php" class="products-filter-form">

        <div class="products-search-box">

            <span class="products-search-icon">⌕</span>

            <input
                type="search"
                name="search"
                placeholder="Search clothing, accessories..."
                value="<?= htmlspecialchars($search) ?>"
            >

        </div>


        <div class="products-filter-control">

            <label for="categoryFilter">CATEGORY</label>

            <select
                name="category_id"
                id="categoryFilter"
            >

                <option value="0">All Categories</option>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int)$category["category_id"] ?>"
                        <?= $selectedCategoryId === (int)$category["category_id"] ? "selected" : "" ?>
                    >

                        <?= htmlspecialchars($category["category_name"]) ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="products-filter-control">

            <label for="sortFilter">SORT BY</label>

            <select name="sort" id="sortFilter">

                <option value="featured" <?= $sort === "featured" ? "selected" : "" ?>>
                    Featured
                </option>

                <option value="newest" <?= $sort === "newest" ? "selected" : "" ?>>
                    Newest
                </option>

                <option value="price_low" <?= $sort === "price_low" ? "selected" : "" ?>>
                    Price: Low to High
                </option>

                <option value="price_high" <?= $sort === "price_high" ? "selected" : "" ?>>
                    Price: High to Low
                </option>

                <option value="name" <?= $sort === "name" ? "selected" : "" ?>>
                    Name: A to Z
                </option>

            </select>

        </div>


        <button type="submit" class="products-filter-button">
            APPLY FILTER
        </button>

        <a href="products.php" class="products-reset-button">
            RESET
        </a>

    </form>


    <!-- CATEGORY QUICK LINKS -->

    <div class="products-category-links">

        <a
            href="products.php"
            class="<?= $selectedCategoryId === 0 ? "selected" : "" ?>"
        >
            All Products
        </a>

        <?php foreach ($categories as $category): ?>

            <a
                href="products.php?category=<?= urlencode(strtolower(str_replace(" ", "-", $category["category_name"]))) ?>"
                class="<?= $selectedCategoryId === (int)$category["category_id"] ? "selected" : "" ?>"
            >

                <?= htmlspecialchars($category["category_name"]) ?>

            </a>

        <?php endforeach; ?>

    </div>


    <!-- PRODUCT GRID -->

    <?php if (!empty($products)): ?>

        <div class="products-grid">

            <?php foreach ($products as $product): ?>

                <?php

                $imagePath = trim($product["image_path"] ?? "");

                if ($imagePath === "") {

                    $imagePath = $fallbackImages[
                        (int)$product["category_id"]
                    ] ?? $fallbackImages[4];

                }

                $imageAlt = trim($product["image_alt"] ?? "");

                if ($imageAlt === "") {
                    $imageAlt = $product["product_name"];
                }

                ?>

                <article class="store-product-card">

                    <a
                        href="product-details.php?id=<?= (int)$product["product_id"] ?>"
                        class="store-product-image"
                    >

                        <img
                            src="<?= htmlspecialchars($imagePath) ?>"
                            alt="<?= htmlspecialchars($imageAlt) ?>"
                            loading="lazy"
                        >

                        <?php if ((int)$product["is_featured"] === 1): ?>

                            <span class="store-product-badge">
                                FEATURED
                            </span>

                        <?php endif; ?>

                        <span class="store-product-overlay">
                            VIEW PRODUCT →
                        </span>

                    </a>


                    <div class="store-product-information">

                        <span class="store-product-category">
                            <?= htmlspecialchars($product["category_name"]) ?>
                        </span>

                        <h3>
                            <a href="product-details.php?id=<?= (int)$product["product_id"] ?>">
                                <?= htmlspecialchars($product["product_name"]) ?>
                            </a>
                        </h3>

                        <p class="store-product-description">
                            <?= htmlspecialchars(
                                mb_strimwidth(
                                    $product["description"] ?? "",
                                    0,
                                    90,
                                    "..."
                                )
                            ) ?>
                        </p>

                        <div class="store-product-bottom">

                            <strong>
                                LKR <?= number_format((float)$product["base_price"], 2) ?>
                            </strong>

                            <a
                                href="product-details.php?id=<?= (int)$product["product_id"] ?>"
                                class="store-product-arrow"
                                aria-label="View <?= htmlspecialchars($product["product_name"]) ?>"
                            >
                                ↗
                            </a>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <!-- EMPTY SEARCH RESULT -->

        <div class="products-empty-state">

            <span>⌕</span>

            <h3>No products found</h3>

            <p>
                We couldn't find products matching your search.
                Try another product name or category.
            </p>

            <a href="products.php" class="products-empty-button">
                VIEW ALL PRODUCTS
            </a>

        </div>

    <?php endif; ?>

</section>


<!-- ======================================
     SHOPPING PROMOTION
====================================== -->

<section class="products-bottom-banner">

    <div>

        <span class="products-eyebrow">
            MAKE IT YOUR STYLE
        </span>

        <h2>
            A little change.<br>
            A fresh new look.
        </h2>

        <p>
            Discover the StyleHub collection and find
            something that feels like you.
        </p>

    </div>

    <a href="gallery.php" class="products-banner-button">
        VIEW OUR GALLERY →
    </a>

</section>


<?php

require_once "includes/footer.php";

$stmt->close();
$conn->close();

?>












