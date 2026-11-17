
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "config/database.php";

// Read the selected category from the URL.
$selectedCategory = filter_var(
    $_GET["category"] ?? 0,
    FILTER_VALIDATE_INT
);

if (!$selectedCategory || $selectedCategory < 0) {
    $selectedCategory = 0;
}

// Load all product categories.
$categories = [];

$categoryResult = $conn->query(
    "SELECT category_id, category_name
     FROM categories
     ORDER BY category_id ASC"
);

while ($category = $categoryResult->fetch_assoc()) {
    $categories[] = $category;
}

// Check whether the selected category exists.
$validCategoryIds = array_column($categories, "category_id");

if (
    $selectedCategory !== 0 &&
    !in_array($selectedCategory, $validCategoryIds)
) {
    $selectedCategory = 0;
}

// Load gallery images from the database.
$galleryItems = [];

if ($selectedCategory > 0) {
    $galleryStmt = $conn->prepare(
        "SELECT
            p.product_id,
            p.product_name,
            c.category_name,
            pi.image_path,
            pi.alt_text
         FROM products p
         INNER JOIN categories c
            ON p.category_id = c.category_id
         LEFT JOIN product_images pi
            ON p.product_id = pi.product_id
         WHERE p.is_active = 1
           AND p.category_id = ?
         ORDER BY
            p.product_name ASC,
            pi.is_primary DESC,
            pi.display_order ASC,
            pi.image_id ASC"
    );

    $galleryStmt->bind_param("i", $selectedCategory);
    $galleryStmt->execute();

    $galleryResult = $galleryStmt->get_result();

    while ($item = $galleryResult->fetch_assoc()) {
        $galleryItems[] = $item;
    }

    $galleryStmt->close();

} else {
    $galleryResult = $conn->query(
        "SELECT
            p.product_id,
            p.product_name,
            c.category_name,
            pi.image_path,
            pi.alt_text
         FROM products p
         INNER JOIN categories c
            ON p.category_id = c.category_id
         LEFT JOIN product_images pi
            ON p.product_id = pi.product_id
         WHERE p.is_active = 1
         ORDER BY
            p.product_name ASC,
            pi.is_primary DESC,
            pi.display_order ASC,
            pi.image_id ASC"
    );

    while ($item = $galleryResult->fetch_assoc()) {
        $galleryItems[] = $item;
    }
}

$pageTitle = "Gallery | StyleHub";

require_once "includes/header.php";
?>

<section class="gallery-page">

    
<div class="gallery-hero gallery-hero-slideshow">

    <div class="gallery-slides">

        <div class="gallery-slide active">
            <img
                src="https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=2000&q=85"
                alt="Fashion models showcasing modern clothing"
            >
        </div>

        <div class="gallery-slide">
            <img
                src="https://images.unsplash.com/photo-1490481651871-ab68de25d43d?auto=format&fit=crop&w=2000&q=85"
                alt="Modern fashion clothing collection"
            >
        </div>

        <div class="gallery-slide">
            <img
                src="https://images.unsplash.com/photo-1485230895905-ec40ba36b9bc?auto=format&fit=crop&w=2000&q=85"
                alt="Contemporary fashion editorial"
            >
        </div>

    </div>

    <div class="gallery-hero-overlay"></div>

    <div class="gallery-hero-content">

        <p class="gallery-eyebrow">STYLEHUB COLLECTION</p>

        <h1>Our Fashion Gallery</h1>

        <p>
            Explore our clothing and accessories collection.
            Discover styles for every occasion and every story.
        </p>

        <a href="#gallery-collection" class="gallery-hero-button">
            EXPLORE COLLECTION <span>→</span>
        </a>

    </div>

    <div class="gallery-slide-indicators">
        <button class="gallery-indicator active" type="button"
                aria-label="Show slide 1" aria-pressed="true"></button>
        <button class="gallery-indicator" type="button"
                aria-label="Show slide 2" aria-pressed="false"></button>
        <button class="gallery-indicator" type="button"
                aria-label="Show slide 3" aria-pressed="false"></button>
    </div>

</div>


    <div class="gallery-container">

        <div class="gallery-intro">
            <div>
                <p class="gallery-section-label">EXPLORE OUR COLLECTION</p>
                <h2>Style Inspiration</h2>
                <p>
                    Browse our latest fashion pieces and find something
                    that matches your personal style.
                </p>
            </div>

            <span class="gallery-image-count">
                <?= count($galleryItems) ?> Images
            </span>
        </div>

        <nav class="gallery-filters" aria-label="Filter gallery by category">

            <a
                href="gallery.php"
                class="gallery-filter <?= $selectedCategory === 0 ? "active" : "" ?>"
                <?= $selectedCategory === 0 ? 'aria-current="page"' : "" ?>
            >
                All
            </a>

            <?php foreach ($categories as $category): ?>

                <?php
                $categoryId = (int) $category["category_id"];
                $isActive = ($selectedCategory === $categoryId);
                ?>

                <a
                    href="gallery.php?category=<?= $categoryId ?>"
                    class="gallery-filter <?= $isActive ? "active" : "" ?>"
                    <?= $isActive ? 'aria-current="page"' : "" ?>
                >
                    <?= htmlspecialchars($category["category_name"], ENT_QUOTES, "UTF-8") ?>
                </a>

            <?php endforeach; ?>

        </nav>

        <?php if (empty($galleryItems)): ?>

            <div class="gallery-empty">
                <h2>No Gallery Images Found</h2>

                <p>
                    There are currently no products or images available
                    in this category.
                </p>

                <a href="gallery.php" class="gallery-button">
                    View All Images
                </a>
            </div>

        <?php else: ?>

            <div class="gallery-grid">

                <?php foreach ($galleryItems as $item): ?>

                    <article class="gallery-card">

                        <a
                            href="product-details.php?id=<?= (int) $item["product_id"] ?>"
                            class="gallery-image-link"
                            aria-label="View <?= htmlspecialchars($item["product_name"], ENT_QUOTES, "UTF-8") ?>"
                        >

                            <?php if (!empty($item["image_path"])): ?>

                                <img
                                    src="<?= htmlspecialchars($item["image_path"], ENT_QUOTES, "UTF-8") ?>"
                                    alt="<?= htmlspecialchars(
                                        $item["alt_text"] ?: $item["product_name"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="gallery-image-placeholder">
                                    <span>StyleHub</span>
                                </div>

                            <?php endif; ?>

                            <span class="gallery-view-overlay">
                                View Product
                            </span>

                        </a>

                        <div class="gallery-card-info">

                            <div>
                                <p class="gallery-category">
                                    <?= htmlspecialchars($item["category_name"], ENT_QUOTES, "UTF-8") ?>
                                </p>

                                <h3>
                                    <?= htmlspecialchars($item["product_name"], ENT_QUOTES, "UTF-8") ?>
                                </h3>
                            </div>

                            <a
                                href="product-details.php?id=<?= (int) $item["product_id"] ?>"
                                class="gallery-view-link"
                            >
                                View
                            </a>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

        <div class="gallery-bottom">
            <h2>Find Your Next Favourite</h2>

            <p>
                Explore the complete StyleHub collection and discover
                your next fashion essential.
            </p>

            <a href="products.php" class="gallery-button">
                Shop All Products
            </a>
        </div>

    </div>

</section>


<!-- GALLERY SLIDESHOW JAVASCRIPT -->
<script>
document.addEventListener("DOMContentLoaded", function () {

    const slides = document.querySelectorAll(".gallery-slide");
    const indicators = document.querySelectorAll(".gallery-indicator");

    if (slides.length === 0 || slides.length !== indicators.length) {
        return;
    }

    let currentSlide = 0;
    let slideshowTimer;

    function showSlide(index) {

        slides[currentSlide].classList.remove("active");
        indicators[currentSlide].classList.remove("active");
        indicators[currentSlide].setAttribute("aria-pressed", "false");

        currentSlide = index;

        slides[currentSlide].classList.add("active");
        indicators[currentSlide].classList.add("active");
        indicators[currentSlide].setAttribute("aria-pressed", "true");
    }

    function nextSlide() {
        const nextIndex = (currentSlide + 1) % slides.length;
        showSlide(nextIndex);
    }

    function startSlideshow() {
        clearInterval(slideshowTimer);
        slideshowTimer = setInterval(nextSlide, 3000);
    }

    indicators.forEach(function (indicator, index) {

        indicator.addEventListener("click", function () {
            showSlide(index);
            startSlideshow();
        });

    });

    startSlideshow();

});
</script>

<?php require_once "includes/footer.php"; ?>


