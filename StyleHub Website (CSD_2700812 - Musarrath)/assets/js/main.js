
// ======================================
// STYLEHUB - MAIN JAVASCRIPT
// ======================================

document.addEventListener("DOMContentLoaded", function () {

    const menuToggle = document.getElementById("menuToggle");
    const mainNavigation = document.getElementById("mainNavigation");

    // Mobile navigation
    if (menuToggle && mainNavigation) {

        menuToggle.addEventListener("click", function () {

            const isOpen = mainNavigation.classList.toggle("open");

            menuToggle.classList.toggle("open", isOpen);

            menuToggle.setAttribute("aria-expanded", isOpen);

        });

        // Close menu after selecting a link
        mainNavigation.querySelectorAll("a").forEach(function (link) {

            link.addEventListener("click", function () {

                mainNavigation.classList.remove("open");
                menuToggle.classList.remove("open");

                menuToggle.setAttribute("aria-expanded", "false");

            });

        });

        // Close menu with Escape key
        document.addEventListener("keydown", function (event) {

            if (event.key === "Escape") {

                mainNavigation.classList.remove("open");
                menuToggle.classList.remove("open");

                menuToggle.setAttribute("aria-expanded", "false");

            }

        });

    }

});


