
<?php
$pageTitle = "StyleHub | Modern Fashion for Everyone";

require_once "includes/header.php";

// Sample homepage categories
$categories = [
    [
        "name" => "Women's Collection",
        "description" => "Explore everyday elegance",
        "image" => "https://i.pinimg.com/736x/73/f3/56/73f3562d92a25fe57e605265574cbe65.jpg",
        "link" => "products.php?category=women"
    ],
    [
        "name" => "Men's Collection",
        "description" => "Discover modern essentials",
        "image" => "https://img.magnific.com/free-photo/young-man-model-posing-street_1303-14448.jpg?semt=ais_hybrid&w=740&q=80",
        "link" => "products.php?category=men"
    ],
    [
        "name" => "Accessories",
        "description" => "Complete your look",
        "image" => "https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTzo2eogdvWBSEKEwalJA2WCsqlhL_jsviQOdfqzDShaQ&s=10",
        "link" => "products.php?category=accessories"
    ]
];

// Sample featured products
$featuredProducts = [
    [
        "name" => "Classic Everyday Shirt",
        "category" => "MEN'S WEAR",
        "price" => "LKR 4,500",
        "image" => "https://oldnavy.com.ph/cdn/shop/files/cn61402351_1200x.jpg?v=1770788630",
        "label" => "BEST SELLER"
    ],
    [
        "name" => "Essential Casual Outfit",
        "category" => "WOMEN'S WEAR",
        "price" => "LKR 5,900",
        "image" => "https://assets.vogue.com/photos/65f9a77331380608139567f8/master/w_1600%2Cc_limit/GettyImages-1817088152.jpg",
        "label" => "NEW ARRIVAL"
    ],
    [
        "name" => "Minimal Style Bag",
        "category" => "ACCESSORIES",
        "price" => "LKR 3,750",
        "image" => "https://i.pinimg.com/736x/06/31/03/063103f92228a94c196b2ee69342b169.jpg",
        "label" => "FEATURED"
    ],
    [
        "name" => "Modern Street Sneakers",
        "category" => "FOOTWEAR",
        "price" => "LKR 7,500",
        "image" => "https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=700&q=85",
        "label" => "POPULAR"
    ]
];
?>

<!-- ======================================
     HOME HERO SLIDESHOW
====================================== -->

<section class="home-hero">

    <div class="home-hero-content">

        <span class="home-eyebrow" id="hero-eyebrow">
            THE NEW SEASON COLLECTION
        </span>

        <h1 id="hero-heading">
            Simple looks.<br>
            <span>Better living.</span>
        </h1>

        <p id="hero-description">
            Discover clothing that feels as good as it looks.
            Explore modern essentials, everyday comfort and
            timeless styles at StyleHub.
        </p>

        <div class="home-hero-actions">

            <a href="products.php" class="home-button">
                SHOP COLLECTION <span>→</span>
            </a>

            <a href="about.php" class="home-text-link">
                Discover our story
            </a>

        </div>

        <div class="home-hero-note">
            <span class="home-note-line"></span>
            <span id="hero-note">STYLE THAT FEELS LIKE YOU</span>
        </div>

    </div>


    <div class="home-hero-image" id="home-hero-slider">

        <img
            id="hero-slide-image"
            src="https://burst.shopifycdn.com/photos/model-posing-in-red-light.jpg?width=925&format=pjpg&exif=0&iptc=0"
            alt="Modern women's fashion collection"
        >

        <div class="home-image-caption">
            <span id="hero-caption-left">01 / NEW SEASON</span>
            <span id="hero-caption-right">EVERYDAY ELEGANCE</span>
        </div>

        <div class="home-image-badge">
            <span>STYLE</span>
            <strong>YOUR<br>WAY.</strong>
        </div>

        <div class="home-slider-controls" aria-label="Slideshow controls">

            <button
                type="button"
                class="home-slider-dot active"
                data-slide="0"
                aria-label="Show slide 1"
                aria-pressed="true"
            ></button>

            <button
                type="button"
                class="home-slider-dot"
                data-slide="1"
                aria-label="Show slide 2"
                aria-pressed="false"
            ></button>

            <button
                type="button"
                class="home-slider-dot"
                data-slide="2"
                aria-label="Show slide 3"
                aria-pressed="false"
            ></button>

        </div>

    </div>

</section>


<!-- ======================================
     STYLEHUB BRAND FEATURES
====================================== -->

<section class="home-intro-strip">

    <article class="home-intro-item">

        <div class="intro-icon">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M16 4l4 3-3 5-3-2v10H6V10l-3 2-3-5 4-3 4 2h4z"
                      transform="translate(2 0)"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.5"
                      stroke-linejoin="round"/>
            </svg>
        </div>

        <div class="intro-content">
            <h3>Everyday Fashion</h3>
            <p>Discover modern styles for your daily wardrobe.</p>
        </div>

    </article>


    <article class="home-intro-item">

        <div class="intro-icon">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="8" r="3.5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.5"/>
                <path d="M4.5 21c.5-4.2 3.1-6.5 7.5-6.5s7 2.3 7.5 6.5"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.5"
                      stroke-linecap="round"/>
            </svg>
        </div>

        <div class="intro-content">
            <h3>Style for Everyone</h3>
            <p>Explore clothing for different tastes and occasions.</p>
        </div>

    </article>


    <article class="home-intro-item">

        <div class="intro-icon">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 1.9-1.5L21 8H6"
                      fill="none"
                      stroke="currentColor"
                      stroke-width="1.5"
                      stroke-linecap="round"
                      stroke-linejoin="round"/>
                <circle cx="10" cy="20" r="1.2" fill="currentColor"/>
                <circle cx="18" cy="20" r="1.2" fill="currentColor"/>
            </svg>
        </div>

        <div class="intro-content">
            <h3>Easy Shopping</h3>
            <p>Find your favourites with a simple shopping experience.</p>
        </div>

    </article>

</section>

<!-- ======================================
     SHOP BY CATEGORY
====================================== -->

<section class="home-section home-categories">

    <div class="home-section-heading">

        <div>
            <span class="home-eyebrow">FIND YOUR STYLE</span>

            <h2>Shop by category</h2>

            <p>
                Explore collections made for your everyday moments.
            </p>
        </div>

        <a href="products.php" class="home-view-link">
            VIEW ALL COLLECTIONS →
        </a>

    </div>


    <div class="home-category-grid">

        <?php foreach ($categories as $category): ?>

            <a
                href="<?= htmlspecialchars($category["link"]) ?>"
                class="home-category-card"
            >

                <img
                    src="<?= htmlspecialchars($category["image"]) ?>"
                    alt="<?= htmlspecialchars($category["name"]) ?>"
                    loading="lazy"
                >

                <div class="home-category-overlay">

                    <div>
                        <span>
                            <?= htmlspecialchars($category["description"]) ?>
                        </span>

                        <h3>
                            <?= htmlspecialchars($category["name"]) ?>
                        </h3>
                    </div>

                    <span class="home-category-arrow">↗</span>

                </div>

            </a>

        <?php endforeach; ?>

    </div>

</section>


<!-- ======================================
     FEATURED PRODUCTS
====================================== -->

<section class="home-section home-featured">

    <div class="home-section-heading">

        <div>
            <span class="home-eyebrow">HANDPICKED FOR YOU</span>

            <h2>Featured collection</h2>

            <p>
                Discover selected styles for your wardrobe.
            </p>
        </div>

        <a href="products.php" class="home-view-link">
            EXPLORE ALL PRODUCTS →
        </a>

    </div>


    <div class="home-product-grid">

        <?php foreach ($featuredProducts as $product): ?>

            <article class="home-product-card">

                <a href="products.php" class="home-product-image">

                    <img
                        src="<?= htmlspecialchars($product["image"]) ?>"
                        alt="<?= htmlspecialchars($product["name"]) ?>"
                        loading="lazy"
                    >

                    <span class="home-product-label">
                        <?= htmlspecialchars($product["label"]) ?>
                    </span>

                    <span class="home-product-view">
                        VIEW COLLECTION →
                    </span>

                </a>

                <div class="home-product-info">

                    <span class="home-product-category">
                        <?= htmlspecialchars($product["category"]) ?>
                    </span>

                    <h3>
                        <?= htmlspecialchars($product["name"]) ?>
                    </h3>

                    <p class="home-product-price">
                        <?= htmlspecialchars($product["price"]) ?>
                    </p>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

</section>


<!-- ======================================
     ABOUT STYLEHUB
====================================== -->

<section class="home-about">

    <div class="home-about-image">

        <img
            src="https://news.virginia.edu/sites/default/files/Header-SF-HistoricDressCollection-EFM-JD-v2.jpg"
            alt="Carefully styled clothing and fashion essentials"
            loading="lazy"
        >

    </div>

    <div class="home-about-content">

        <span class="home-eyebrow">MORE THAN JUST CLOTHING</span>

        <h2>
            Fashion should<br>
            feel <em>personal.</em>
        </h2>

        <p>
            At StyleHub, we believe personal style is a way of
            expressing who you are. Our vision is to bring together
            modern designs, comfortable essentials and versatile
            fashion for everyday life.
        </p>

        <a href="about.php" class="home-button home-button-dark">
            GET TO KNOW US <span>→</span>
        </a>

        <div class="home-about-signature">
            STYLEHUB. — YOUR STYLE. YOUR STORY.
        </div>

    </div>

</section>


<!-- ======================================
     PROMOTIONAL BANNER
====================================== -->

<section class="home-promo">

    <div class="home-promo-content">

        <span class="home-eyebrow">A FRESH WAY TO DRESS</span>

        <h2>
            Your next favourite<br>
            look starts here.
        </h2>

        <p>
            Find versatile pieces that bring confidence
            to every occasion.
        </p>

        <a href="products.php" class="home-button home-button-light">
            EXPLORE STYLEHUB <span>→</span>
        </a>

    </div>

    <div class="home-promo-decoration">
        S / H
    </div>

</section>


<!-- ======================================
     WHY CHOOSE STYLEHUB
====================================== -->

<section class="home-section home-benefits">

    <div class="home-benefits-heading">

        <span class="home-eyebrow">THE STYLEHUB DIFFERENCE</span>

        <h2>Made for your everyday.</h2>

        <p>
            Fashion, comfort and a shopping experience
            designed around you.
        </p>

    </div>


    <div class="home-benefit-grid">

        <div class="home-benefit-card">

            <span class="home-benefit-icon">🔅</span>

            <h3>Curated Collections</h3>

            <p>
                Explore carefully selected styles for
                different tastes and occasions.
            </p>

        </div>


        <div class="home-benefit-card">

            <span class="home-benefit-icon">💎</span>

            <h3>Everyday Comfort</h3>

            <p>
                Discover versatile fashion designed
                to fit naturally into daily life.
            </p>

        </div>


        <div class="home-benefit-card">

            <span class="home-benefit-icon">❤️</span>

            <h3>Customer Focused</h3>

            <p>
                Enjoy a simple shopping experience
                with clear product information.
            </p>

        </div>


        <div class="home-benefit-card">

            <span class="home-benefit-icon">↗️</span>

            <h3>Discover Your Style</h3>

            <p>
                Find pieces that help express
                your own individual personality.
            </p>

        </div>

    </div>

</section>


<script>
document.addEventListener("DOMContentLoaded", function () {

    const slides = [
        {
            image: "https://burst.shopifycdn.com/photos/model-posing-in-red-light.jpg?width=925&format=pjpg&exif=0&iptc=0",
            alt: "Modern women's fashion collection",
            eyebrow: "THE NEW SEASON COLLECTION",
            heading: "Simple looks.<br><span>Better living.</span>",
            description: "Discover clothing that feels as good as it looks. Explore modern essentials, everyday comfort and timeless styles at StyleHub.",
            note: "STYLE THAT FEELS LIKE YOU",
            captionLeft: "01 / NEW SEASON",
            captionRight: "EVERYDAY ELEGANCE"
        },
        {
            image: "https://img.magnific.com/free-photo/african-american-man_1303-3996.jpg?semt=ais_hybrid&w=740&q=80",
            alt: "Contemporary street fashion outfit",
            eyebrow: "EXPRESS YOUR PERSONALITY",
            heading: "Own your style.<br><span>Make it yours.</span>",
            description: "Explore versatile clothing and modern essentials that help you express your individuality every day.",
            note: "YOUR STYLE. YOUR RULES.",
            captionLeft: "02 / MODERN STYLE",
            captionRight: "EXPRESS YOURSELF"
        },
        {
            image: "https://burst.shopifycdn.com/photos/fashion-model-poses-with-scarf.jpg?width=925&format=pjpg&exif=0&iptc=0",
            alt: "Fashion shopping and lifestyle collection",
            eyebrow: "FASHION FOR EVERY MOMENT",
            heading: "Find your look.<br><span>Feel confident.</span>",
            description: "From everyday outfits to finishing accessories, discover styles for different occasions and every part of life.",
            note: "CONFIDENCE IN EVERY LOOK",
            captionLeft: "03 / YOUR COLLECTION",
            captionRight: "MADE FOR EVERYDAY"
        }
    ];

    const image = document.getElementById("hero-slide-image");
    const heading = document.getElementById("hero-heading");
    const eyebrow = document.getElementById("hero-eyebrow");
    const description = document.getElementById("hero-description");
    const note = document.getElementById("hero-note");
    const captionLeft = document.getElementById("hero-caption-left");
    const captionRight = document.getElementById("hero-caption-right");
    const slider = document.getElementById("home-hero-slider");
    const dots = document.querySelectorAll(".home-slider-dot");

    if (!image || !slider || dots.length !== slides.length) {
        return;
    }

    let currentSlide = 0;
    let slideTimer;

    // Preload the slideshow images.
    slides.forEach(function (slide) {
        const preloadImage = new Image();
        preloadImage.src = slide.image;
    });

    function showSlide(index) {

        currentSlide = index;

        image.classList.add("changing");

        window.setTimeout(function () {

            const slide = slides[currentSlide];

            image.src = slide.image;
            image.alt = slide.alt;

            heading.innerHTML = slide.heading;
            eyebrow.textContent = slide.eyebrow;
            description.textContent = slide.description;
            note.textContent = slide.note;
            captionLeft.textContent = slide.captionLeft;
            captionRight.textContent = slide.captionRight;

            image.classList.remove("changing");

        }, 250);

        dots.forEach(function (dot, dotIndex) {

            const isActive = dotIndex === currentSlide;

            dot.classList.toggle("active", isActive);
            dot.setAttribute("aria-pressed", isActive ? "true" : "false");

        });
    }

    function startSlideshow() {

        clearInterval(slideTimer);

        slideTimer = setInterval(function () {

            const nextSlide = (currentSlide + 1) % slides.length;
            showSlide(nextSlide);

        }, 3000);
    }

    // Allow visitors to select a slide manually.
    dots.forEach(function (dot) {

        dot.addEventListener("click", function () {

            const selectedSlide = Number(this.dataset.slide);

            showSlide(selectedSlide);
            startSlideshow();

        });

    });

    // Pause automatic changes while the mouse is over the image.
    slider.addEventListener("mouseenter", function () {
        clearInterval(slideTimer);
    });

    slider.addEventListener("mouseleave", function () {
        startSlideshow();
    });

    // Start the slideshow.
    startSlideshow();

});
</script>


<?php
require_once "includes/footer.php";
?>
