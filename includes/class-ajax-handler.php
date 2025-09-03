<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class ProductLibrary_Ajax_Handler
{

    public function __construct()
    {
        // AJAX actions for logged in and non-logged in users
        add_action('wp_ajax_filter_products', array($this, 'filter_products'));
        add_action('wp_ajax_nopriv_filter_products', array($this, 'filter_products'));

        add_action('wp_ajax_load_more_products', array($this, 'load_more_products'));
        add_action('wp_ajax_nopriv_load_more_products', array($this, 'load_more_products'));

        add_action('wp_ajax_get_product_modal', array($this, 'get_product_modal'));
        add_action('wp_ajax_nopriv_get_product_modal', array($this, 'get_product_modal'));
    }

    public function filter_products()
    {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'product_library_nonce')) {
            wp_die('Security check failed');
        }

        $search = sanitize_text_field($_POST['search']);
        $types = isset($_POST['types']) && is_array($_POST['types']) ? array_map('sanitize_text_field', $_POST['types']) : array();
        $locations = isset($_POST['locations']) && is_array($_POST['locations']) ? array_map('sanitize_text_field', $_POST['locations']) : array();
        $posts_per_page = intval($_POST['posts_per_page']) ?: 16;

        $args = array(
            'post_type' => 'product_library_item',
            'post_status' => 'publish',
            'posts_per_page' => $posts_per_page,
            'paged' => 1,
        );

        // Add search query
        if (!empty($search)) {
            $args['s'] = $search;
        }

        // Add taxonomy filters
        $tax_query = array('relation' => 'AND');

        if (!empty($types)) {
            $tax_query[] = array(
                'taxonomy' => 'product_type',
                'field' => 'slug',
                'terms' => $types,
                'operator' => 'IN'
            );
        }

        if (!empty($locations)) {
            $tax_query[] = array(
                'taxonomy' => 'product_location',
                'field' => 'slug',
                'terms' => $locations,
                'operator' => 'IN'
            );
        }

        if (count($tax_query) > 1) {
            $args['tax_query'] = $tax_query;
        }

        $query = new WP_Query($args);

        ob_start();
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $this->render_product_card(get_the_ID());
            }
        } else {
            echo '<div class="no-products-found">No products found matching your filter combinations.</div>';
        }

        $products_html = ob_get_clean();

        wp_reset_postdata();

        $response = array(
            'success' => true,
            'html' => $products_html,
            'found_posts' => $query->found_posts,
            'max_pages' => $query->max_num_pages,
            'current_page' => 1
        );

        wp_send_json($response);
    }

    public function load_more_products()
    {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'product_library_nonce')) {
            wp_die('Security check failed');
        }

        $search = sanitize_text_field($_POST['search']);
        $types = isset($_POST['types']) && is_array($_POST['types']) ? array_map('sanitize_text_field', $_POST['types']) : array();
        $locations = isset($_POST['locations']) && is_array($_POST['locations']) ? array_map('sanitize_text_field', $_POST['locations']) : array();
        $paged = intval($_POST['paged']);
        $posts_per_page = intval($_POST['posts_per_page']) ?: 16;

        $args = array(
            'post_type' => 'product_library_item',
            'post_status' => 'publish',
            'posts_per_page' => $posts_per_page,
            'paged' => $paged,
        );

        // Add search query
        if (!empty($search)) {
            $args['s'] = $search;
        }

        // Add taxonomy filters
        $tax_query = array('relation' => 'AND');

        if (!empty($types)) {
            $tax_query[] = array(
                'taxonomy' => 'product_type',
                'field' => 'slug',
                'terms' => $types,
                'operator' => 'IN'
            );
        }

        if (!empty($locations)) {
            $tax_query[] = array(
                'taxonomy' => 'product_location',
                'field' => 'slug',
                'terms' => $locations,
                'operator' => 'IN'
            );
        }

        if (count($tax_query) > 1) {
            $args['tax_query'] = $tax_query;
        }

        $query = new WP_Query($args);

        ob_start();
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $this->render_product_card(get_the_ID());
            }
        }

        $products_html = ob_get_clean();

        wp_reset_postdata();

        $response = array(
            'success' => true,
            'html' => $products_html,
            'current_page' => $paged,
            'max_pages' => $query->max_num_pages
        );

        wp_send_json($response);
    }

    public function get_product_modal()
    {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'product_library_nonce')) {
            wp_die('Security check failed');
        }

        $product_id = intval($_POST['product_id']);

        if (!$product_id) {
            wp_send_json_error('Invalid product ID');
        }

        $product = get_post($product_id);

        if (!$product || $product->post_type !== 'product_library_item') {
            wp_send_json_error('Product not found');
        }

        // Get taxonomies
        $types = wp_get_post_terms($product_id, 'product_type');
        $locations = wp_get_post_terms($product_id, 'product_location');

        ob_start();
        include PRODUCT_LIBRARY_PATH . 'templates/product-modal.php';
        $modal_html = ob_get_clean();

        wp_send_json_success(array('html' => $modal_html));
    }

    private function render_product_card($product_id)
    {
        $product = get_post($product_id);
        $featured_image = get_the_post_thumbnail_url($product_id, 'medium');

        $types = wp_get_post_terms($product_id, 'product_type');
        $locations = wp_get_post_terms($product_id, 'product_location');
        $quote_handler = new ProductLibrary_Quote_Handler();
        $reflection = new ReflectionClass($quote_handler);
        $method = $reflection->getMethod('get_quote_list_from_cookie');
        $method->setAccessible(true);
        $quote_list = $method->invoke($quote_handler);

        // Check if product already exists in quote
        $product_exists = false;
        foreach ($quote_list as $item) {
            if ($item['id'] == $product_id) {
                $product_exists = true;
                break;
            }
        }

?>
        <div class="product-card" data-product-id="<?php echo $product_id; ?>">
            <div class="product-image">
                <?php if ($featured_image): ?>
                    <img src="<?php echo esc_url($featured_image); ?>" alt="<?php echo esc_attr($product->post_title); ?>" loading="lazy">
                <?php else: ?>
                    <div class="no-image-placeholder">
                        <span>No Image</span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="product-info">
                <h3 class="product-title"><?php echo esc_html($product->post_title); ?></h3>
                <div class="product-taxonomies">
                    <?php if (!empty($types)): ?>
                        <span class="product-type">Type: <?php echo esc_html($types[0]->name); ?></span>
                    <?php endif; ?>
                    <?php if (!empty($locations)): ?>
                        <span class="product-location">Location: <?php echo esc_html($locations[0]->name); ?></span>
                    <?php endif; ?>
                </div>
                <div class="product-excerpt">
                    <?php echo wp_trim_words(get_the_excerpt($product_id), 15); ?>
                </div>
            </div>
            <div class="product-actions">
                <button class="btn btn-primary view-product" data-product-id="<?php echo $product_id; ?>">
                    View Details
                </button>
                <?php if ($product_exists): ?>
                    <button class="btn add-to-quote btn-primary view-quote" data-product-id="<?php echo $product_id; ?>" data-product-title="<?php echo esc_attr($product->post_title); ?>" data-product-number="">
                        View Quote
                    </button>
                <?php else: ?>
                    <button class="btn btn-secondary add-to-quote" data-product-id="<?php echo $product_id; ?>" data-product-title="<?php echo esc_attr($product->post_title); ?>" data-product-number="">
                        Add to Quote
                    </button>
                <?php endif; ?>
            </div>
        </div>
<?php
    }
}
