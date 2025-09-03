<?php
/**
 * Admin functionality for Product Library plugin
 * Handles shortcode management and page selection
 */

if (!defined('ABSPATH')) {
    exit;
}

class ProductLibrary_Admin {
    
    private $shortcodes = array();
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('init', array($this, 'initialize_shortcodes'));
    }
    
    public function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=product_library_item',
            'Shortcode Settings',
            'Shortcode Settings',
            'manage_options',
            'product-library-shortcodes',
            array($this, 'admin_page')
        );
    }
    
    public function register_settings() {
        register_setting('product_library_shortcode_settings', 'product_library_page_settings');
    }
    
    public function initialize_shortcodes() {
        $this->shortcodes = array(
            'product_library' => array(
                'name' => 'Product Library',
                'shortcode' => '[product_library posts_per_page="16"]',
                'description' => 'Displays the product library with filtering options, search functionality, and AJAX-powered product grid. Users can filter products by type and location, view product details in modals, and add products to quote lists.',
                'usage' => 'Place this shortcode on a page where you want to display the main product catalog. It includes sidebar filters, search box, and product grid with pagination.'
            ),
            'quote_form' => array(
                'name' => 'Quote Form',
                'shortcode' => '[quote_form]',
                'description' => 'Displays a comprehensive quote request form where customers can submit their information and selected products for quotation. Sends email notifications to both customer and admin.',
                'usage' => 'Place this shortcode on a dedicated quote page where customers can fill out their details and submit quote requests. The form collects customer information and selected products from their quote list.'
            )
        );
    }
    
    public function admin_page() {
        // Handle form submission
        if (isset($_POST['submit']) && wp_verify_nonce($_POST['_wpnonce'], 'product_library_shortcode_settings-options')) {
            $page_settings = array();
            if (isset($_POST['product_library_page_settings'])) {
                $page_settings = $_POST['product_library_page_settings'];
                // Sanitize the data
                foreach ($page_settings as $key => $value) {
                    $page_settings[$key] = intval($value);
                }
            }
            update_option('product_library_page_settings', $page_settings);
            echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
        }
        
        $current_settings = get_option('product_library_page_settings', array());
        ?>
        <div class="wrap">
            <h1>Product Library - Shortcode Settings</h1>
            
            <!-- Shortcode Information -->
            <div class="shortcode-info-section">
                <h2>Available Shortcodes</h2>
                
                <?php foreach ($this->shortcodes as $key => $shortcode_info): ?>
                <div class="shortcode-card">
                    <div class="shortcode-header">
                        <h3><?php echo esc_html($shortcode_info['name']); ?></h3>
                        <code class="shortcode-code"><?php echo esc_html($shortcode_info['shortcode']); ?></code>
                    </div>
                    
                    <div class="shortcode-details">
                        <div class="shortcode-description">
                            <h4>What it does:</h4>
                            <p><?php echo esc_html($shortcode_info['description']); ?></p>
                        </div>
                        
                        <div class="shortcode-usage">
                            <h4>How to use:</h4>
                            <p><?php echo esc_html($shortcode_info['usage']); ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Page Selection Form -->
            <div class="page-selection-section">
                <h2>Configure Shortcode Pages</h2>
                <p>Select the pages where each shortcode is used. These URLs will be available throughout the plugin for redirects and navigation.</p>
                
                <form method="post" action="">
                    <?php wp_nonce_field('product_library_shortcode_settings-options'); ?>
                    
                    <table class="form-table">
                        <?php foreach ($this->shortcodes as $key => $shortcode_info): ?>
                        <tr>
                            <th scope="row">
                                <label for="<?php echo esc_attr($key); ?>_page">
                                    <?php echo esc_html($shortcode_info['name']); ?> Page
                                </label>
                            </th>
                            <td>
                                <?php
                                $selected_page = isset($current_settings[$key]) ? $current_settings[$key] : '';
                                $pages = get_pages(array('post_status' => 'publish'));
                                ?>
                                <select name="product_library_page_settings[<?php echo esc_attr($key); ?>]" 
                                        id="<?php echo esc_attr($key); ?>_page" 
                                        class="regular-text">
                                    <option value="">Select a page...</option>
                                    <?php foreach ($pages as $page): ?>
                                        <option value="<?php echo $page->ID; ?>" 
                                                <?php selected($selected_page, $page->ID); ?>>
                                            <?php echo esc_html($page->post_title); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="description">
                                    Select the page where the <code><?php echo esc_html($shortcode_info['shortcode']); ?></code> shortcode is used.
                                </p>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                    
                    <?php submit_button('Save Page Settings'); ?>
                </form>
            </div>
            
            <!-- Current Configuration -->
            <?php if (!empty($current_settings)): ?>
            <div class="current-config-section">
                <h2>Current Configuration</h2>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Shortcode</th>
                            <th>Configured Page</th>
                            <th>Page URL</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($this->shortcodes as $key => $shortcode_info): ?>
                        <tr>
                            <td>
                                <strong><?php echo esc_html($shortcode_info['name']); ?></strong><br>
                                <code><?php echo esc_html($shortcode_info['shortcode']); ?></code>
                            </td>
                            <td>
                                <?php
                                if (isset($current_settings[$key]) && !empty($current_settings[$key])) {
                                    $page = get_post($current_settings[$key]);
                                    if ($page) {
                                        echo '<strong>' . esc_html($page->post_title) . '</strong>';
                                        echo '<br><small>Page ID: ' . $page->ID . '</small>';
                                    } else {
                                        echo '<span style="color: #d63638;">Page not found</span>';
                                    }
                                } else {
                                    echo '<span style="color: #d63638;">Not configured</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php
                                if (isset($current_settings[$key]) && !empty($current_settings[$key])) {
                                    $page = get_post($current_settings[$key]);
                                    if ($page) {
                                        $url = get_permalink($page->ID);
                                        echo '<a href="' . esc_url($url) . '" target="_blank">' . esc_url($url) . '</a>';
                                    } else {
                                        echo '-';
                                    }
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        
        <style>
            .shortcode-info-section {
                margin-bottom: 30px;
            }
            
            .shortcode-card {
                background: #fff;
                border: 1px solid #ccd0d4;
                border-radius: 4px;
                padding: 20px;
                margin-bottom: 20px;
                box-shadow: 0 1px 1px rgba(0,0,0,.04);
            }
            
            .shortcode-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 15px;
                padding-bottom: 10px;
                border-bottom: 1px solid #ddd;
            }
            
            .shortcode-header h3 {
                margin: 0;
                color: #23282d;
            }
            
            .shortcode-code {
                background: #f1f1f1;
                padding: 5px 10px;
                border-radius: 3px;
                font-size: 14px;
                color: #d63638;
            }
            
            .shortcode-details {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 20px;
            }
            
            .shortcode-description h4,
            .shortcode-usage h4 {
                margin-top: 0;
                margin-bottom: 8px;
                color: #1d2327;
            }
            
            .shortcode-description p,
            .shortcode-usage p {
                margin: 0;
                color: #646970;
                line-height: 1.5;
            }
            
            .page-selection-section,
            .current-config-section,
            .developer-info-section {
                background: #fff;
                border: 1px solid #ccd0d4;
                border-radius: 4px;
                padding: 20px;
                margin-bottom: 20px;
                box-shadow: 0 1px 1px rgba(0,0,0,.04);
            }
            
            .code-examples {
                background: #f6f7f7;
                border: 1px solid #c3c4c7;
                border-radius: 4px;
                padding: 15px;
            }
            
            .code-examples h4 {
                margin-top: 0;
            }
            
            .code-examples ul {
                margin-bottom: 15px;
            }
            
            .code-examples li {
                margin-bottom: 5px;
            }
            
            .code-examples pre {
                background: #2c3e50;
                color: #ecf0f1;
                padding: 15px;
                border-radius: 4px;
                overflow-x: auto;
                font-size: 13px;
                line-height: 1.4;
            }
            
            @media (max-width: 782px) {
                .shortcode-details {
                    grid-template-columns: 1fr;
                }
            }
        </style>
        <?php
    }
    
    /**
     * Static helper methods to get configured page URLs
     */
    public static function get_product_library_url() {
        return self::get_page_url('product_library');
    }
    
    public static function get_quote_form_url() {
        return self::get_page_url('quote_form');
    }
    
    public static function get_page_url($shortcode_key) {
        $page_settings = get_option('product_library_page_settings', array());
        
        if (isset($page_settings[$shortcode_key]) && !empty($page_settings[$shortcode_key])) {
            $page_id = $page_settings[$shortcode_key];
            return get_permalink($page_id);
        }
        
        return '';
    }
    
    /**
     * Get all configured page URLs
     */
    public static function get_all_page_urls() {
        $page_settings = get_option('product_library_page_settings', array());
        $urls = array();
        
        foreach ($page_settings as $key => $page_id) {
            if (!empty($page_id)) {
                $urls[$key] = get_permalink($page_id);
            }
        }
        
        return $urls;
    }
}
