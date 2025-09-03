<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get featured image
$featured_image = get_the_post_thumbnail_url($product_id, 'large');
$image_url = $featured_image ? $featured_image : '';
$image_alt = $product->post_title;
?>

<div class="product-modal-content">

    <div class="product-modal-header">
        <h2 class="product-modal-title"><?php echo esc_html($product->post_title); ?></h2>
    </div>

    <div class="product-modal-body">

        <div class="product-modal-media">
            <?php if ($image_url): ?>
                <div class="product-modal-image">
                    <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($image_alt); ?>" />
                </div>
            <?php else: ?>
                <div class="no-image-placeholder">
                    <span>No Image</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="product-modal-info">

            <?php if (!empty($types) || !empty($locations)): ?>
                <div class="product-modal-taxonomies">
                    <?php if (!empty($types)): ?>
                        <div class="taxonomy-group">
                            <strong>Type:</strong>
                            <?php
                            $type_names = array();
                            foreach ($types as $type) {
                                $type_names[] = $type->name;
                            }
                            echo esc_html(implode(', ', $type_names));
                            ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($locations)): ?>
                        <div class="taxonomy-group">
                            <strong>Location:</strong>
                            <?php
                            $location_names = array();
                            foreach ($locations as $location) {
                                $location_names[] = $location->name;
                            }
                            echo esc_html(implode(', ', $location_names));
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($product->post_excerpt)): ?>
                <div class="product-modal-excerpt">
                    <h4>Excerpt</h4>
                    <p><?php echo esc_html($product->post_excerpt); ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($product->post_content)): ?>
                <div class="product-modal-description">
                    <h4>Description</h4>
                    <div><?php echo wp_kses_post($product->post_content); ?></div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="product-modal-footer">
        <div class="modal-actions">
            <button class="btn btn-primary add-to-quote-modal"
                data-product-id="<?php echo $product_id; ?>"
                data-product-title="<?php echo esc_attr($product->post_title); ?>"
                data-product-number="">
                Add to Quote
            </button>
        </div>
    </div>
</div>