<?php
/**
 * Plugin Name: Product Library
 * Plugin URI: https://github.com/Ronak3899/product-library-quotation
 * Description: A comprehensive product library with custom post types, taxonomies, AJAX filtering, and quote request system.
 * Version: 1.0.0
 * Author: Ronak Hapaliya
 * License: GPL v2 or later
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check WordPress version compatibility
if (version_compare(get_bloginfo('version'), '5.0', '<')) {
    add_action('admin_notices', 'product_library_version_notice');
    return;
}

function product_library_version_notice() {
    echo '<div class="notice notice-error"><p>';
    echo '<strong>Product Library Plugin:</strong> This plugin requires WordPress 5.0 or higher. ';
    echo 'Please upgrade WordPress to use this plugin.';
    echo '</p></div>';
}

// Define plugin constants
define('PRODUCT_LIBRARY_VERSION', '1.0.0');
define('PRODUCT_LIBRARY_PATH', plugin_dir_path(__FILE__));
define('PRODUCT_LIBRARY_URL', plugin_dir_url(__FILE__));

// Main plugin class
class ProductLibrary {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        
        // Include required files
        $this->include_files();
        
        // Initialize components
        add_action('plugins_loaded', array($this, 'init_components'));
    }
    
    public function init() {
        // Register custom post types and taxonomies
        $this->register_post_types();
        $this->register_taxonomies();
        
        // Add shortcodes
        add_shortcode('product_library', array($this, 'product_library_shortcode'));
        add_shortcode('quote_form', array($this, 'quote_form_shortcode'));
    }
    
    private function include_files() {
        require_once PRODUCT_LIBRARY_PATH . 'includes/class-quote-handler.php';
        require_once PRODUCT_LIBRARY_PATH . 'includes/class-ajax-handler.php';
        require_once PRODUCT_LIBRARY_PATH . 'includes/class-admin.php';
    }
    
    public function init_components() {
        new ProductLibrary_Ajax_Handler();
        new ProductLibrary_Quote_Handler();
        
        // Initialize admin functionality
        if (is_admin()) {
            new ProductLibrary_Admin();
        }
    }
    
    public function enqueue_scripts() {
        wp_enqueue_script('product-library-js', PRODUCT_LIBRARY_URL . 'assets/js/product-library.js', array('jquery'), PRODUCT_LIBRARY_VERSION, true);
        wp_enqueue_style('product-library-css', PRODUCT_LIBRARY_URL . 'assets/css/product-library.css', array(), PRODUCT_LIBRARY_VERSION);
        
        // Localize script for AJAX
        wp_localize_script('product-library-js', 'product_library_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('product_library_nonce')
        ));
    }
    
    public function admin_enqueue_scripts() {
        wp_enqueue_style('product-library-admin-css', PRODUCT_LIBRARY_URL . 'assets/css/admin.css', array(), PRODUCT_LIBRARY_VERSION);
    }
    
    private function register_post_types() {
        // Register Products CPT
        register_post_type('product_library_item', array(
            'labels' => array(
                'name' => 'Product Library Items',
                'singular_name' => 'Product Library Item',
                'add_new' => 'Add New Product Item',
                'add_new_item' => 'Add New Product Item',
                'edit_item' => 'Edit Product Item',
                'new_item' => 'New Product Item',
                'view_item' => 'View Product Item',
                'search_items' => 'Search Product Items',
                'not_found' => 'No product items found',
                'not_found_in_trash' => 'No product items found in Trash'
            ),
            'public' => true,
            'has_archive' => true,
            'menu_icon' => 'dashicons-products',
            'supports' => array('title', 'thumbnail', 'excerpt', 'editor'),
            'show_in_rest' => false,
            'rewrite' => array('slug' => 'product-library')
        ));
        
        // Register Quotes CPT
        register_post_type('product_quote', array(
            'labels' => array(
                'name' => 'Product Quotes',
                'singular_name' => 'Product Quote',
                'add_new' => 'Add New Product Quote',
                'edit_item' => 'Edit Product Quote',
                'view_item' => 'View Product Quote',
                'search_items' => 'Search Product Quotes'
            ),
            'public' => false,
            'show_ui' => true,
            'menu_icon' => 'dashicons-format-quote',
            'supports' => array('title', 'editor'),
            'capability_type' => 'post',
            'show_in_menu' => true
        ));
    }
    
    private function register_taxonomies() {
        // Register Type taxonomy (hierarchical)
        register_taxonomy('product_type', 'product_library_item', array(
            'labels' => array(
                'name' => 'Product Types',
                'singular_name' => 'Product Type',
                'search_items' => 'Search Product Types',
                'all_items' => 'All Product Types',
                'parent_item' => 'Parent Product Type',
                'parent_item_colon' => 'Parent Product Type:',
                'edit_item' => 'Edit Product Type',
                'update_item' => 'Update Product Type',
                'add_new_item' => 'Add New Product Type',
                'new_item_name' => 'New Product Type Name'
            ),
            'hierarchical' => true,
            'show_ui' => true,
            'show_admin_column' => true,
            'query_var' => true,
            'rewrite' => array('slug' => 'product-type'),
            'show_in_rest' => true
        ));
        
        // Register Location taxonomy (hierarchical)
        register_taxonomy('product_location', 'product_library_item', array(
            'labels' => array(
                'name' => 'Product Locations',
                'singular_name' => 'Product Location',
                'search_items' => 'Search Product Locations',
                'all_items' => 'All Product Locations',
                'parent_item' => 'Parent Product Location',
                'parent_item_colon' => 'Parent Product Location:',
                'edit_item' => 'Edit Product Location',
                'update_item' => 'Update Product Location',
                'add_new_item' => 'Add New Product Location',
                'new_item_name' => 'New Product Location Name'
            ),
            'hierarchical' => true,
            'show_ui' => true,
            'show_admin_column' => true,
            'query_var' => true,
            'rewrite' => array('slug' => 'product-location'),
            'show_in_rest' => true
        ));
    }
    
    public function product_library_shortcode($atts) {
        $atts = shortcode_atts(array(
            'posts_per_page' => 16
        ), $atts);
        
        ob_start();
        include PRODUCT_LIBRARY_PATH . 'templates/product-library.php';
        return ob_get_clean();
    }
    
    public function quote_form_shortcode($atts) {
        ob_start();
        include PRODUCT_LIBRARY_PATH . 'templates/quote-form.php';
        return ob_get_clean();
    }
}

// Initialize the plugin
new ProductLibrary();

// Activation hook
register_activation_hook(__FILE__, 'product_library_activate');
function product_library_activate() {
    // Create an instance to register post types and taxonomies
    $plugin = new ProductLibrary();
    $plugin->init();
    
    // Flush rewrite rules to ensure custom post types work
    flush_rewrite_rules();
    
    // Set default options
    if (!get_option('product_library_version')) {
        add_option('product_library_version', PRODUCT_LIBRARY_VERSION);
    }
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'product_library_deactivate');
function product_library_deactivate() {
    // Flush rewrite rules on deactivation
    flush_rewrite_rules();
}
