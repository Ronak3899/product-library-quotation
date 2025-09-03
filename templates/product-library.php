<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get taxonomy terms for filters
$product_types = get_terms(array(
    'taxonomy' => 'product_type',
    'hide_empty' => true,
    'hierarchical' => true,
    'parent' => 0
));

$product_locations = get_terms(array(
    'taxonomy' => 'product_location',
    'hide_empty' => true,
    'hierarchical' => true,
    'parent' => 0
));

// Initial products query
$initial_args = array(
    'post_type' => 'product_library_item',
    'post_status' => 'publish',
    'posts_per_page' => $atts['posts_per_page'],
    'paged' => 1
);

$initial_query = new WP_Query($initial_args);
?>

<div id="product-library-container" class="product-library-container">

    <div class="product-library-layout">

        <!-- Sidebar Filters -->
        <aside class="product-filters-sidebar">
            <div class="filters-header">
                <h3>Filter Products</h3>
                <div class="filter-actions-mobile">
                    <button id="close-filters" class="btn btn-primary" style="display: none;">Close</button>
                    <button id="clear-filters" class="btn-link">Clear All</button>
                </div>
            </div>
            <!-- Search Filter -->
            <div class="filter-group">
                <label for="product-search">Search Products:</label>
                <input type="text" id="product-search" placeholder="Search by name or product number..." />
            </div>

            <!-- Type Filter -->
            <?php if (!empty($product_types)): ?>
                <div class="filter-group">
                    <label>Product Type:</label>
                    <div class="checkbox-filters" id="product-type-filters">
                        <?php foreach ($product_types as $type): ?>
                            <div class="filter-item">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="product_type[]" value="<?php echo esc_attr($type->slug); ?>" class="filter-checkbox">
                                    <?php echo esc_html($type->name); ?>
                                </label>
                            </div>
                            <?php
                            // Get child terms
                            $child_types = get_terms(array(
                                'taxonomy' => 'product_type',
                                'hide_empty' => true,
                                'parent' => $type->term_id
                            ));

                            foreach ($child_types as $child_type):
                            ?>
                                <div class="filter-item child-filter">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="product_type[]" value="<?php echo esc_attr($child_type->slug); ?>" class="filter-checkbox">
                                        <?php echo esc_html($child_type->name); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Location Filter -->
            <?php if (!empty($product_locations)): ?>
                <div class="filter-group">
                    <label>Product Location:</label>
                    <div class="checkbox-filters" id="product-location-filters">
                        <?php foreach ($product_locations as $location): ?>
                            <div class="filter-item">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="product_location[]" value="<?php echo esc_attr($location->slug); ?>" class="filter-checkbox">
                                    <?php echo esc_html($location->name); ?>
                                </label>
                            </div>
                            <?php
                            // Get child terms
                            $child_locations = get_terms(array(
                                'taxonomy' => 'product_location',
                                'hide_empty' => true,
                                'parent' => $location->term_id
                            ));

                            foreach ($child_locations as $child_location):
                            ?>
                                <div class="filter-item child-filter">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="product_location[]" value="<?php echo esc_attr($child_location->slug); ?>" class="filter-checkbox">
                                        <?php echo esc_html($child_location->name); ?>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="filter-actions">
                <button id="apply-filters" class="btn btn-primary">Apply Filters</button>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="product-library-main">

            <!-- Results Info -->
            <div class="results-info">
                <div class="results-count">
                    <span id="products-count"><?php echo $initial_query->found_posts; ?></span> products found
                </div>

                <!-- Mobile Filter Toggle -->
                <button class="mobile-filter-toggle" id="mobile-filter-toggle">
                    <span>Filters</span>
                </button>
            </div>

            <!-- Loading Indicator -->
            <div id="loading-indicator" class="loading-indicator" style="display: none;">
                <div class="loading-spinner"></div>
                <span>Loading products...</span>
            </div>

            <!-- Products Grid -->
            <div id="products-grid" class="products-grid">
                <?php if ($initial_query->have_posts()): ?>
                    <?php while ($initial_query->have_posts()): $initial_query->the_post(); ?>
                        <?php
                        $ajax_handler = new ProductLibrary_Ajax_Handler();
                        $ajax_handler_reflection = new ReflectionClass($ajax_handler);
                        $render_method = $ajax_handler_reflection->getMethod('render_product_card');
                        $render_method->setAccessible(true);
                        $render_method->invoke($ajax_handler, get_the_ID());
                        ?>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-products-found">No products found.</div>
                <?php endif; ?>
            </div>

            <!-- Load More Button -->
            <?php if ($initial_query->max_num_pages > 1): ?>
                <div class="load-more-container">
                    <button id="load-more-products" class="btn btn-secondary btn-large"
                        data-page="1"
                        data-max-pages="<?php echo $initial_query->max_num_pages; ?>"
                        data-posts-per-page="<?php echo $atts['posts_per_page']; ?>">
                        Load More Products
                    </button>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Product Modal -->
<div id="product-modal" class="product-modal" style="display: none;">
    <div class="modal-overlay"></div>
    <div class="modal-content">
        <button class="modal-close">&times;</button>
        <div class="modal-body">
            <!-- Product details will be loaded here -->
        </div>
    </div>
</div>

<!-- Quote Cart Modal -->
<div id="quote-cart-modal" class="quote-cart-modal" style="display: none;">
    <div class="modal-overlay"></div>
    <div class="modal-content">
        <button class="modal-close">&times;</button>
        <div class="modal-header">
            <h3>Quote List</h3>
        </div>
        <div class="modal-body">
            <div id="quote-cart-items">
                <!-- Quote items will be loaded here -->
            </div>
            <div class="quote-cart-actions">
                <button id="clear-quote-cart" class="btn btn-secondary">Clear All</button>
                <button id="proceed-to-quote" class="btn btn-primary">Request Quote</button>
            </div>
        </div>
    </div>
</div>

<?php
// Get configured page URLs for JavaScript use
$quote_form_url = ProductLibrary_Admin::get_quote_form_url();
$product_library_url = ProductLibrary_Admin::get_product_library_url();
?>

<script type="text/javascript">
    // Store configuration for JavaScript
    window.productLibraryConfig = {
        postsPerPage: <?php echo $atts['posts_per_page']; ?>,
        ajaxUrl: '<?php echo admin_url('admin-ajax.php'); ?>',
        nonce: '<?php echo wp_create_nonce('product_library_nonce'); ?>',
        quoteFormUrl: '<?php echo esc_js($quote_form_url); ?>',
        productLibraryUrl: '<?php echo esc_js($product_library_url); ?>'
    };
</script>

<?php
wp_reset_postdata();
?>