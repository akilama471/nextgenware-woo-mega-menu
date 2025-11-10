<?php
if (!defined('ABSPATH')) exit;

// Faster cache (2 minutes)
define("WMM_DEFAULT_PRODUCT_LIMIT", 8);
define("WMM_CACHE_EXPIRY", 2 * MINUTE_IN_SECONDS);

function wmm_get_products($cat_id, $limit = WMM_DEFAULT_PRODUCT_LIMIT)
{
    $args = [
        'limit'    => $limit,
        'category' => [get_term($cat_id)->slug],
    ];

    $cache_key = "wmm_products_{$cat_id}_{$limit}";
    $cached = get_transient($cache_key);

    if ($cached) return $cached;

    $products = wc_get_products($args);
    set_transient($cache_key, $products, WMM_CACHE_EXPIRY);
    return $products;
}

function wmm_render_menu($atts = [])
{
    // Parse shortcode attributes
    $atts = shortcode_atts([
        'count' => WMM_DEFAULT_PRODUCT_LIMIT,
        'style' => 'card',
        'event' => 'hover' // New parameter: click/hover
    ], $atts);

    $product_limit = intval($atts['count']);
    $display_style = sanitize_text_field($atts['style']);
    $open_event = sanitize_text_field($atts['event']); // click or hover

    // Get all product categories
    $all_cats = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);

    // Filter categories to only include those with more than 1 product
    $cats = array_filter($all_cats, function ($cat) use ($product_limit) {
        $products = wc_get_products([
            'limit' => 2, // We only need to check if there's at least 1 product
            'category' => [$cat->slug],
        ]);
        return count($products) > 1;
    });

    ob_start(); ?>

    <ul id="wmm-container" class="wmm-desktop-menu" data-count="<?php echo esc_attr($product_limit); ?>" data-style="<?php echo esc_attr($display_style); ?>" data-event="<?php echo esc_attr($open_event); ?>">
        <li class="wmm-toggle-item">
            <button id="wmm-toggle">All Categories ▾</button>
        </li>
        <li class="wmm-wrapper-item">
            <div id="wmm-wrapper">
                <button class="wmm-mobile-close">&times;</button>
                <ul class="wmm-cat-list">
                    <?php foreach ($cats as $cat): ?>
                        <?php
                        $category_link = get_term_link($cat);
                        ?>
                        <li class="wmm-cat-item" data-cat-id="<?php echo esc_attr($cat->term_id); ?>" data-limit="<?php echo esc_attr($product_limit); ?>" data-style="<?php echo esc_attr($display_style); ?>">
                            <a href="<?php echo esc_url($category_link); ?>"><?php echo esc_html($cat->name); ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="wmm-product-panel"></div>
            </div>
        </li>
    </ul>

    <ul id="wmm-mobile-container" class="wmm-mobile-menu">
        <li class="wmm-mobile-toggle-item">
            <button id="wmm-mobile-toggle">All Categories ▾</button>
        </li>
        <li class="wmm-mobile-wrapper-item">
            <div id="wmm-mobile-wrapper">                                
                <div class="wmm-mobile-action-buttons">
                    <button class="wmm-view-cart-btn">View Cart</button>
                    <button class="wmm-checkout-btn">Checkout</button>
                    <button class="wmm-mobile-close">&times;</button>
                </div>
                <div class="wmm-mobile-cart-summary">
                    <div class="wmm-cart-items">
                        <span class="wmm-cart-label">Items:</span>
                        <span class="wmm-cart-value" id="wmm-cart-item-count">0</span>
                    </div>
                    <div class="wmm-cart-total">
                        <span class="wmm-cart-label">Total:</span>
                        <span class="wmm-cart-value" id="wmm-cart-total-value">$0.00</span>
                    </div>
                    <div class="wmm-cart-weight">
                        <span class="wmm-cart-label">Weight:</span>
                        <span class="wmm-cart-value" id="wmm-cart-total-weight">0 kg</span>
                    </div>
                </div>                
                <ul class="wmm-mobile-cat-list">
                    <?php foreach ($cats as $cat): ?>
                        <?php
                        $category_link = get_term_link($cat);
                        ?>
                        <li class="wmm-mobile-cat-item" data-cat-id="<?php echo esc_attr($cat->term_id); ?>">
                            <a href="<?php echo esc_url($category_link); ?>" class="wmm-mobile-cat-link"><?php echo esc_html($cat->name); ?></a>
                            <ul class="wmm-mobile-products-list" style="display: none;"></ul>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </li>
    </ul>
    <?php
    $output = ob_get_clean();

    return $output;
}

add_shortcode('woo_mega_menu', 'wmm_render_menu');

add_action('wp_ajax_wmm_products', 'wmm_ajax_products');
add_action('wp_ajax_nopriv_wmm_products', 'wmm_ajax_products');

// Add AJAX handler for mobile menu products
add_action('wp_ajax_wmm_mobile_products', 'wmm_ajax_mobile_products');
add_action('wp_ajax_nopriv_wmm_mobile_products', 'wmm_ajax_mobile_products');

// Add AJAX handler for adding products to cart
add_action('wp_ajax_wmm_add_to_cart', 'wmm_ajax_add_to_cart');
add_action('wp_ajax_nopriv_wmm_add_to_cart', 'wmm_ajax_add_to_cart');

// Add AJAX handler for getting cart summary
add_action('wp_ajax_wmm_get_cart_summary', 'wmm_ajax_get_cart_summary');
add_action('wp_ajax_nopriv_wmm_get_cart_summary', 'wmm_ajax_get_cart_summary');

add_filter('the_content', 'wmm_disable_autop', 9);
function wmm_disable_autop($content)
{
    if (has_shortcode($content, 'woo_mega_menu')) {
        remove_filter('the_content', 'wpautop');
        remove_filter('the_content', 'wptexturize');
    }
    return $content;
}
// Debug: Log when AJAX actions are registered
if (defined('WP_DEBUG') && WP_DEBUG) {
    error_log('WMM AJAX actions registered');
}

function wmm_ajax_add_to_cart()
{
    // Debug: Log that the function was called
    error_log('wmm_ajax_add_to_cart function called');

    // Log the incoming request for debugging
    error_log('wmm_ajax_add_to_cart called with: ' . print_r($_POST, true));

    // Check nonce for security
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wmm_add_to_cart_nonce')) {
        wp_send_json_error('Security check failed: ' . (isset($_POST['nonce']) ? 'Invalid nonce' : 'Nonce not set'));
        return;
    }

    $product_id = intval($_POST['product_id']);

    if ($product_id <= 0) {
        wp_send_json_error('Invalid product ID');
        return;
    }

    // Add to cart
    $added = WC()->cart->add_to_cart($product_id);

    error_log('Product added to cart result: ' . ($added ? 'success' : 'failed') . ' for product ID: ' . $product_id);

    if ($added) {
        // Get updated cart summary
        $cart_summary = wmm_get_cart_summary();
        
        wp_send_json_success([
            'message' => 'Product added to cart successfully!',
            'cart_count' => get_cart_count_any($product_id),
            'cart_summary' => $cart_summary
        ]);
    } else {
        wp_send_json_error('Could not add product to cart');
    }
}

function wmm_ajax_get_cart_summary()
{
    // Check nonce for security
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'wmm_add_to_cart_nonce')) {
        wp_send_json_error('Security check failed');
        return;
    }
    
    // Get cart summary
    $cart_summary = wmm_get_cart_summary();
    
    wp_send_json_success($cart_summary);
}

function get_cart_count_any($id)
{
    $count = 0;

    foreach (WC()->cart->get_cart() as $cart_item) {
        if (
            $cart_item['product_id'] == $id ||
            $cart_item['variation_id'] == $id
        ) {
            $count += $cart_item['quantity'];
        }
    }

    return $count;
}

function wmm_get_cart_summary() {
    $cart = WC()->cart;
    $item_count = 0;
    $total_value = 0;
    $total_weight = 0;
    
    foreach ($cart->get_cart() as $cart_item) {
        $item_count += $cart_item['quantity'];
        $total_value += $cart_item['line_total'];
        
        // Get product weight
        $product = $cart_item['data'];
        if ($product && $product->has_weight()) {
            $weight = $product->get_weight();
            $total_weight += $weight * $cart_item['quantity'];
        }
    }
    
    return [
        'item_count' => $item_count,
        'total_value' => $total_value,
        'total_weight' => $total_weight
    ];
}

function wmm_ajax_products()
{
    $cat_id = intval($_POST['cat_id']);
    $limit = isset($_POST['limit']) ? intval($_POST['limit']) : WMM_DEFAULT_PRODUCT_LIMIT;
    $style = isset($_POST['style']) ? sanitize_text_field($_POST['style']) : 'card';

    // For list style, we want to show up to 20 products (10 per column)
    $list_limit = ($style === 'list') ? 20 : $limit;
    $products = wmm_get_products($cat_id, $list_limit);

    ob_start();

    if ($style === 'list') {
        // List style layout
        echo '<div class="wmm-products-list fade-in slide-in">';

        // Get category image
        $category = get_term($cat_id, 'product_cat');
        $thumbnail_id = get_term_meta($category->term_id, 'thumbnail_id', true);
        $image = wp_get_attachment_url($thumbnail_id);

        echo '<div class="wmm-list-container">';

        // Split products into two columns (max 10 each)
        $first_column_products = array_slice($products, 0, 10);
        $second_column_products = array_slice($products, 10, 10);

        // First column
        echo '<div class="wmm-list-column wmm-list-column-1">';
        foreach ($first_column_products as $p) {
            $link = get_permalink($p->get_id());
            $stock_status = $p->get_stock_status();
            $is_purchasable = $p->is_purchasable();

            echo '<div class="wmm-list-item">';
            echo '<a href="' . esc_url($link) . '" class="wmm-list-link">' . esc_html($p->get_name()) . '</a>';            
            echo '</div>';            
        }
        echo '</div>';

        // Second column
        echo '<div class="wmm-list-column wmm-list-column-2">';
        foreach ($second_column_products as $p) {
            $link = get_permalink($p->get_id());
            echo '<div class="wmm-list-item">';
            echo '<a href="' . esc_url($link) . '" class="wmm-list-link">' . esc_html($p->get_name()) . '</a>';
            echo '</div>';
        }
        echo '</div>';

        // Third column - Category image
        echo '<div class="wmm-list-column wmm-list-column-3">';
        if ($image) {
            echo '<img src="' . esc_url($image) . '" alt="' . esc_attr($category->name) . '" class="wmm-category-image">';
        }
        echo '</div>';

        echo '</div>'; // .wmm-list-container

        // Add "View All Products" link if there are more products than the limit
        if (count($products) >= $list_limit) {
            $category_link = get_term_link($category);
            echo '<div class="wmm-view-all-container">';
            echo '<a href="' . esc_url($category_link) . '" class="wmm-view-all-btn">View All Products</a>';
            echo '</div>';
        }

        echo '</div>'; // .wmm-products-list
    } else {
        // Card style layout (default)
        echo '<div class="wmm-products fade-in slide-in">';
        foreach ($products as $p) {
            // Get image with multiple size options for better display
            $image_id = $p->get_image_id();
            $img_full = wp_get_attachment_image_src($image_id, 'full');
            $img_large = wp_get_attachment_image_src($image_id, 'large');
            $img_medium = wp_get_attachment_image_src($image_id, 'medium');
            $img_thumbnail = wp_get_attachment_image_src($image_id, 'thumbnail');

            // Use the best available image, fallback to thumbnail
            $img_src = '';
            if (!empty($img_large) && !empty($img_large[0])) {
                $img_src = $img_large[0];
            } elseif (!empty($img_medium) && !empty($img_medium[0])) {
                $img_src = $img_medium[0];
            } elseif (!empty($img_thumbnail) && !empty($img_thumbnail[0])) {
                $img_src = $img_thumbnail[0];
            } else {
                $img_src = wc_placeholder_img_src();
            }

            $price = $p->get_price_html();
            $desc  = $p->get_short_description();
            $link  = get_permalink($p->get_id());

            // Get product stock status
            $stock_status = $p->get_stock_status();
            $is_purchasable = $p->is_purchasable();
            $product_id = $p->get_id();

            echo '<div class="wmm-product">';
            echo '<a href="' . $link . '"><img src="' . esc_url($img_src) . '" class="wmm-img" alt="' . esc_attr($p->get_name()) . '"></a>';
            echo '<div class="wmm-info">';
            echo '<a href="' . $link . '" class="wmm-title">' . esc_html($p->get_name()) . '</a>';
            echo '<div class="wmm-desc">' . wp_kses_post(wp_trim_words(strip_tags($desc), 10)) . '</div>';
            echo '<div class="wmm-row">';
            echo '<div class="wmm-price">' . $price . '</div>';
            if ($stock_status === 'outofstock') {
                echo '<span class="wmm-cart-btn out-of-stock" data-product-id="' . $product_id . '">Out of Stock</span>';
            } elseif ($stock_status === 'onbackorder') {
                echo '<button class="wmm-cart-btn backorder" data-product-id="' . $product_id . '">Pre-Order</button>';
            } elseif (!$is_purchasable) {
                echo '<span class="wmm-cart-btn coming-soon" data-product-id="' . $product_id . '">Coming Soon</span>';
            } else {
                echo '<button class="wmm-cart-btn in-stock" data-product-id="' . $product_id . '">Add to Cart</button>';
            }
            echo '</div></div></div>';
        }

        // Add "View All Products" button if there are more products than the limit
        if (count($products) >= $limit) {
            $category = get_term($cat_id, 'product_cat');
            $category_link = get_term_link($category);
            echo '<div class="wmm-product all-products-item">';
            echo '<div class="wmm-info">';
            echo '<a href="' . esc_url($category_link) . '" class="wmm-title all-products-link">All Products <span class="arrow">➤</span></a>';
            echo '</div></div>';
        }

        echo '</div>';
    }

    $output = ob_get_clean();
    wp_send_json_success($output);
}

function wmm_ajax_mobile_products()
{
    $cat_id = intval($_POST['cat_id']);

    // Get products in category
    $products = wmm_get_products($cat_id, 20); // Get up to 20 products for mobile

    ob_start();

    if (!empty($products)) {
        foreach ($products as $p) {
            $link = get_permalink($p->get_id());
            $product_id = $p->get_id();

            // Get product stock status
            $stock_status = $p->get_stock_status();
            $is_purchasable = $p->is_purchasable();

            echo '<li class="wmm-mobile-product-item">';
            echo '<a href="' . esc_url($link) . '" class="wmm-mobile-product-link">' . esc_html($p->get_name()) . '</a>';
            // echo product price
            echo '<div class="wmm-mobile-product-info"><div class="wmm-mobile-product-price">' . $p->get_price_html() . '</div>';
            // Add to cart button for mobile
            if ($stock_status !== 'outofstock' && $is_purchasable) {
                $button_text = ($stock_status === 'onbackorder') ? 'Pre-Order' : 'Add to Cart';
                $stock_class = ($stock_status === 'onbackorder') ? 'backorder' : 'in-stock';

                echo '<button class="wmm-cart-btn ' . $stock_class . ' wmm-mobile-cart-btn" data-product-id="' . $product_id . '">' . $button_text . '</button>';
            } elseif ($stock_status === 'outofstock') {
                echo '<span class="wmm-cart-btn out-of-stock" data-product-id="' . $p->get_id() . '" disabled>Out of Stock</span>';
            }

            echo '</div></li>';
        }
    } else {
        echo '<li class="wmm-mobile-product-item">';
        echo '<span>No products found</span>';
        echo '</li>';
    }

    $output = ob_get_clean();
    wp_send_json_success($output);
}
