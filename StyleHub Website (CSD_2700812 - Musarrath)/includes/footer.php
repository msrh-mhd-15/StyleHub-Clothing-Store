
</main>

<footer class="site-footer">

    <div class="footer-container">

        <div class="footer-main">

            <!-- Brand -->
            <div class="footer-brand">

                <a href="index.php" class="brand footer-logo">
                    <span class="brand-name">STYLE<span>HUB.</span></span>
                    <span class="brand-caption">YOUR STYLE. YOUR STORY.</span>
                </a>

                <p>
                    Discover your individuality through fashion.
                    StyleHub brings together modern style, everyday
                    comfort and timeless essentials.
                </p>

            </div>

            <!-- Quick Links -->
            <div class="footer-column">

                <h3>Quick Links</h3>

                <a href="index.php">Home</a>
                <a href="about.php">About Us</a>
                <a href="products.php">Our Products</a>
                <a href="gallery.php">Gallery</a>
                <a href="contact.php">Contact Us</a>
                <a href="cart.php">Shopping Cart</a>
                <a href="login.php">My Account</a>
                <a href="profile.php">My Profile</a>
                <a href="admin/login.php">Admin Login</a>

            </div>

            <!-- Social Media -->
            <div class="footer-column footer-social">

                <h3>Follow Us</h3>

                <p>Follow us for new arrivals, fashion inspiration and updates.</p>

                <div class="footer-social-links">

                    <!-- Facebook -->
                    <a href="https://www.facebook.com/stylehub.demo/"
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="StyleHub Facebook demo profile">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="currentColor"
                                d="M13.5 21v-8h2.7l.4-3.1h-3.1V8c0-.9.3-1.5 1.6-1.5h1.6V3.7c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.5-4 4.2v2.1H7.6V13h2.7v8z"/>
                        </svg>
                    </a>

                    <!-- Instagram -->
                    <a href="https://www.instagram.com/stylehub_demo/"
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="StyleHub Instagram demo profile">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="18" height="18" rx="5"
                                fill="none" stroke="currentColor" stroke-width="2"/>
                            <circle cx="12" cy="12" r="4"
                                fill="none" stroke="currentColor" stroke-width="2"/>
                            <circle cx="17.5" cy="6.5" r="1.2" fill="currentColor"/>
                        </svg>
                    </a>

                    <!-- YouTube -->
                    <a href="https://www.youtube.com/@stylehub_demo"
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="StyleHub YouTube demo channel">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="currentColor"
                                d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.2 3.6z"/>
                        </svg>
                    </a>

                    <!-- TikTok -->
                    <a href="https://www.tiktok.com/@stylehub_demo"
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="StyleHub TikTok demo profile">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="currentColor"
                                d="M19.6 6.2a5.4 5.4 0 0 1-3.4-4.7V1h-3.9v15.2a2.9 2.9 0 1 1-2-2.8V9.5a6.8 6.8 0 1 0 5.9 6.7V8.5a9.3 9.3 0 0 0 5.4 1.7V6.4a5.3 5.3 0 0 1-2-.2z"/>
                        </svg>
                    </a>

                    <!-- X -->
                    <a href="https://x.com/stylehub_demo"
                       target="_blank"
                       rel="noopener noreferrer"
                       aria-label="StyleHub X demo profile">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="currentColor"
                                d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3l-5-8.1L4.8 22H1.7l7.3-8.4L.8 2h6.5l4.5 7.5zm-1.1 18h1.7L6.3 3.9H4.5z"/>
                        </svg>
                    </a>

                </div>

                <small class="footer-demo-note">
                    Demonstration social media profiles
                </small>

            </div>

            <!-- Newsletter -->
            <div class="footer-column footer-newsletter">

                <h3>Stay in Style</h3>

                <p>
                    Discover new arrivals, exclusive offers
                    and fashion inspiration.
                </p>

                <form action="contact.php" method="get" class="newsletter-form">

                    <input
                        type="email"
                        name="newsletter_email"
                        placeholder="Your email address"
                        aria-label="Your email address"
                        required
                    >

                    <button type="submit" aria-label="Submit email">
                        →
                    </button>

                </form>

            </div>

        </div>

        <!-- Footer Bottom -->

<div class="footer-bottom" style="
    display: flex !important;
    flex-direction: column !important;
    justify-content: center !important;
    align-items: center !important;
    width: 100%;
    gap: 8px;
    text-align: center !important;
">

    <p style="width: 100%; margin: 0; text-align: center !important;">
        &copy; <?= date("Y") ?> StyleHub. All rights reserved.
    </p>

    <p style="width: 100%; margin: 0; text-align: center !important;">
        Designed with style. Built for you.
    </p>

</div>


    </div>

</footer>

<script src="assets/js/main.js"></script>

</body>
</html>
