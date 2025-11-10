jQuery(function ($) {
    let hoverTimer = null;
    let hoverEnabled = true;
    let lastCat = null;

    // Desktop menu elements
    const $desktopContainer = $("#wmm-container.wmm-desktop-menu");
    const $desktopWrapper = $("#wmm-wrapper");
    const $desktopButton = $("#wmm-toggle");
    const $desktopProductPanel = $(".wmm-product-panel");

    const $desktopClose = $(".wmm-mobile-close");

    // Mobile menu elements
    const $mobileContainer = $("#wmm-mobile-container.wmm-mobile-menu");
    const $mobileWrapper = $("#wmm-mobile-wrapper");
    const $mobileButton = $("#wmm-mobile-toggle");
    const $mobileCloseBtn = $mobileContainer.find(".wmm-mobile-close");

    // Get parameters from container data attributes
    const defaultCount = $desktopContainer.data('count') || 8;
    const defaultStyle = $desktopContainer.data('style') || 'card';
    const openEvent = $desktopContainer.data('event') || 'hover'; // click or hover

    function positionMenu() {
        const rect = $desktopButton[0].getBoundingClientRect();
        $desktopWrapper.css({
            top: rect.bottom + "px"
        });
    }

    function openDesktopMenu() {
        $desktopContainer.addClass("show");

        // Check if we're on mobile
        if (window.innerWidth <= 768) {
            // show button
            $desktopClose.attr('hidden', false);
        } else {
            $desktopClose.attr('hidden', true);
            // For desktop, position menu normally
            positionMenu();
        }

        // ✅ Disable page scroll
        $("body").addClass("wmm-no-scroll");
    }

    function closeDesktopMenu() {
        $desktopContainer.removeClass("show");

        // ✅ Re-enable scroll
        $("body").removeClass("wmm-no-scroll");
    }

    // Mobile menu functions
    function openMobileMenu() {
        $mobileContainer.addClass("show");
        $("body").addClass("wmm-no-scroll");
        
        // Update cart summary when mobile menu is opened
        updateMobileCartSummary();
    }
    
    // Update mobile cart summary
    function updateMobileCartSummary() {
        // Make an AJAX call to get the latest cart summary
        $.ajax({
            url: wmm_ajax_obj.ajax_url,
            type: 'POST',
            data: {
                action: 'wmm_get_cart_summary',
                nonce: wmm_ajax_obj.nonce
            },
            success: function(response) {
                if (response.success && response.data) {
                    $('#wmm-cart-item-count').text(response.data.item_count);
                    $('#wmm-cart-total-value').text('$' + response.data.total_value.toFixed(2));
                    $('#wmm-cart-total-weight').text(response.data.total_weight.toFixed(2) + ' kg');
                }
            },
            error: function() {
                // If there's an error, we'll just keep the default values
                console.log('Failed to update cart summary');
            }
        });
    }

    function closeMobileMenu() {
        $mobileContainer.removeClass("show");
        $("body").removeClass("wmm-no-scroll");
    }

    // Handle desktop menu opening - mobile always opens on click, desktop follows event parameter
    if (window.innerWidth <= 768) {
        // Mobile: Always open menu on click/tap
        $desktopButton.on("click", function (e) {
            e.stopPropagation();
            if ($desktopContainer.hasClass("show")) {
                closeDesktopMenu();
            } else {
                openDesktopMenu();
            }
        });
    } else {
        // Desktop: Follow event parameter
        if (openEvent === 'click') {
            // Open menu on click
            $desktopButton.on("click", function (e) {
                e.stopPropagation();
                if ($desktopContainer.hasClass("show")) {
                    closeDesktopMenu();
                } else {
                    openDesktopMenu();
                }
            });
        } else {
            // Open menu on hover (default behavior)
            $desktopButton.on("mouseenter", function () {
                openDesktopMenu();
            });

            $desktopButton.on("mouseleave", function () {
                // Add a small delay before closing to allow moving to the menu
                setTimeout(() => {
                    if (!$desktopWrapper.is(":hover")) {
                        closeDesktopMenu();
                    }
                }, 300);
            });

            $desktopWrapper.on("mouseleave", function () {
                closeDesktopMenu();
            });
        }
    }

    // Handle window resize to adjust behavior dynamically
    $(window).on("resize", function () {
        // Remove existing event handlers
        $desktopButton.off("click mouseenter mouseleave");
        $desktopWrapper.off("mouseleave");

        if (window.innerWidth <= 768) {
            // Mobile: Always open menu on click/tap
            $desktopButton.on("click", function (e) {
                e.stopPropagation();
                if ($desktopContainer.hasClass("show")) {
                    closeDesktopMenu();
                } else {
                    openDesktopMenu();
                }
            });
        } else {
            // Desktop: Follow event parameter
            if (openEvent === 'click') {
                // Open menu on click
                $desktopButton.on("click", function (e) {
                    e.stopPropagation();
                    if ($desktopContainer.hasClass("show")) {
                        closeDesktopMenu();
                    } else {
                        openDesktopMenu();
                    }
                });
            } else {
                // Open menu on hover (default behavior)
                $desktopButton.on("mouseenter", function () {
                    openDesktopMenu();
                });

                $desktopButton.on("mouseleave", function () {
                    // Add a small delay before closing to allow moving to the menu
                    setTimeout(() => {
                        if (!$desktopWrapper.is(":hover")) {
                            closeDesktopMenu();
                        }
                    }, 300);
                });

                $desktopWrapper.on("mouseleave", function () {
                    closeDesktopMenu();
                });
            }

            // Re-align menu if it's open
            if ($desktopContainer.hasClass("show") && window.innerWidth > 768) {
                positionMenu();
            }
        }
    });

    // Click outside → close
    $(document).on("click", function () {
        closeDesktopMenu();
        closeMobileMenu();
    });

    $desktopWrapper.on("click", function (e) {
        e.stopPropagation();
    });

    // Desktop close button handler
    $desktopClose.on("click", function (e) {
        e.stopPropagation();
        e.preventDefault();
        closeDesktopMenu();
    });

    // Mobile menu close button
    $mobileCloseBtn.on("click", function (e) {
        e.stopPropagation();
        e.preventDefault();
        closeMobileMenu();
    });

    // Re-align on resize
    $(window).on("resize", function () {
        if ($desktopContainer.hasClass("show") && window.innerWidth > 768) {
            positionMenu();
        }
    });

    $desktopProductPanel.on("mouseenter", function () {
        hoverEnabled = false;
    });

    $desktopProductPanel.on("mouseleave", function () {
        hoverEnabled = true;
    });

    // Enhanced category hover with active state (desktop only)
    $(".wmm-cat-item").hover(function () {
        if (!hoverEnabled) return;
        // Only apply hover on desktop
        if (window.innerWidth > 768) {
            let cat_id = $(this).data("cat-id");
            let limit = $(this).data("limit") || defaultCount;
            let style = $(this).data("style") || defaultStyle;

            // Add active class to current category
            $(".wmm-cat-item").removeClass("active");
            $(this).addClass("active");

            if (cat_id === lastCat) return;
            lastCat = cat_id;

            clearTimeout(hoverTimer);

            hoverTimer = setTimeout(() => {

                $desktopProductPanel.html(`
                    <div class="wmm-loading">
                        <div class="wmm-spinner"></div>
                    </div>
                `);

                $.ajax({
                    url: wmm_ajax_obj.ajax_url,
                    type: "POST",
                    data: {
                        action: "wmm_products",
                        cat_id: cat_id,
                        limit: limit,
                        style: style
                    },
                    success: function (response) {
                        if (response.success) {
                            $desktopProductPanel.hide().html(response.data).fadeIn(300);
                        } else {
                            $desktopProductPanel.hide().html('<li>Error loading products</li>').fadeIn(300);
                        }
                    }
                });

            }, 150);
        }
    });

    // Category click handler (for mobile)
    $(document).on("click", ".wmm-cat-item", function (e) {
        // On mobile, clicking a category should redirect to that category page
        if (window.innerWidth <= 768) {
            e.preventDefault();
            const link = $(this).find("a").attr("href");

            // If there's a link, redirect to it
            if (link) {
                window.location.href = link;
            }
        }
    });


    // AJAX add to cart functionality
    // Use event delegation to handle dynamically added elements
    $(document).on('click', '.wmm-cart-btn', function (e) {
        

        e.preventDefault();
        e.stopPropagation();

        const $button = $(this);
        const product_id = $button.data('product-id');

        // Validate product ID
        if (!product_id) {
            alert('Out of stock');
            return;
        }

        // Store original button text for later restoration
        const originalText = $button.text();

        // Show loading state
        $button.addClass('adding').prop('disabled', true).text('Loading...');

        // Check if nonce is available
        if (!wmm_ajax_obj || !wmm_ajax_obj.nonce) {
            alert('Security nonce not available');
            $button.removeClass('adding').prop('disabled', false).text(originalText);
            return;
        }

        // Check if AJAX URL is available
        if (!wmm_ajax_obj || !wmm_ajax_obj.ajax_url) {
            alert('AJAX URL not available');
            $button.removeClass('adding').prop('disabled', false).text(originalText);
            return;
        }

        // AJAX request to add product to cart
        $.ajax({
            url: wmm_ajax_obj.ajax_url,
            type: 'POST',
            data: {
                action: 'wmm_add_to_cart',
                product_id: product_id,
                nonce: wmm_ajax_obj.nonce
            },
            success: function (response) {
                if (response.success) {
                    // Show cart quantity on button
                    $button.removeClass('adding').text(response.data.cart_count).addClass('added');
                    
                    // Update cart summary if available
                    if (response.data.cart_summary) {
                        $('#wmm-cart-item-count').text(response.data.cart_summary.item_count);
                        $('#wmm-cart-total-value').text('$' + response.data.cart_summary.total_value.toFixed(2));
                        $('#wmm-cart-total-weight').text(response.data.cart_summary.total_weight.toFixed(2) + ' kg');
                    }

                    // Optional: Update cart count in header if you have an element for it
                    // $('.cart-count').text(response.data.cart_count);

                    // Reset button after 2 seconds
                    setTimeout(function () {
                        $button.removeClass('added').text(originalText).prop('disabled', false);
                    }, 2000);
                } else {
                    // Show error message
                    $button.removeClass('adding').text('Error').addClass('error');

                    // Reset button after 2 seconds
                    setTimeout(function () {
                        $button.removeClass('error').text(originalText).prop('disabled', false);
                    }, 2000);
                }
            },
            error: function (xhr, status, error) {
                console.log('AJAX Error:', xhr, status, error);
                // Show error message
                $button.removeClass('adding').text('Error').addClass('error');

                // Reset button after 2 seconds
                setTimeout(function () {
                    $button.removeClass('error').text(originalText).prop('disabled', false);
                }, 2000);
            }
        });
    });

    // Mobile menu toggle
    $mobileButton.on("click", function (e) {
        e.stopPropagation();
        if ($mobileContainer.hasClass("show")) {
            closeMobileMenu();
        } else {
            openMobileMenu();
        }
    });

    // Mobile category click to expand products
    $(document).on("click", ".wmm-mobile-cat-link", function (e) {
        e.preventDefault();
        e.stopPropagation(); // Prevent event from bubbling up to document click handler

        const $catItem = $(this).closest(".wmm-mobile-cat-item");
        const $productsList = $catItem.find(".wmm-mobile-products-list");
        const catId = $catItem.data("cat-id");

        // Toggle the products list
        if ($productsList.is(":visible")) {
            $productsList.slideUp(300);
            $catItem.removeClass("expanded");
        } else {
            // If products are already loaded, just show them
            if ($productsList.html().trim() !== "") {
                $productsList.slideDown(300);
                $catItem.addClass("expanded");
            } else {
                // Load products via AJAX
                $productsList.html('<li class="loading">Loading products...</li>');
                $productsList.slideDown(300);
                $catItem.addClass("expanded");

                $.ajax({
                    url: wmm_ajax_obj.ajax_url,
                    type: "POST",
                    data: {
                        action: "wmm_mobile_products",
                        cat_id: catId
                    },
                    success: function (response) {
                        if (response.success) {
                            $productsList.html(response.data);
                        } else {
                            $productsList.html('<li>Error loading products</li>');
                        }
                    },
                    error: function () {
                        $productsList.html('<li>Error loading products</li>');
                    }
                });
            }
        }
    });

    // Remove empty paragraphs from mobile menu links
    $('.wmm-mobile-cat-link').each(function () {
        let $next = $(this).next('p');
        if ($next.length) { $next.remove(); }
    });

    // Remove empty paragraphs from mobile menu categories
    $('#wmm-mobile-container p').each(function () {
        if (!$(this).text().trim()) { $(this).remove(); }
    });
    
    // Handle View Cart button click
    $(document).on('click', '.wmm-view-cart-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        // Close the mobile menu
        closeMobileMenu();
        
        console.log('Trying to click on cart element...');
        // Approach 2: Try to click on existing cart elements
        //var cartClicked = false;
        
        // Try common cart icon/link classes        
        $('.wc-block-mini-cart__button').click();

    });
    
    // Handle Checkout button click
    $(document).on('click', '.wmm-checkout-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        // Close the mobile menu
        closeMobileMenu();
        
        // Redirect to WooCommerce checkout page
        window.location.href = wmm_ajax_obj.checkout_url;
    });

});