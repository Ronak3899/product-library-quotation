<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class ProductLibrary_Quote_Handler {
    
    public function __construct() {
        // AJAX actions for quote submission
        add_action('wp_ajax_submit_quote', array($this, 'submit_quote'));
        add_action('wp_ajax_nopriv_submit_quote', array($this, 'submit_quote'));
        
        // AJAX actions for quote management
        add_action('wp_ajax_add_to_quote_list', array($this, 'add_to_quote_list'));
        add_action('wp_ajax_nopriv_add_to_quote_list', array($this, 'add_to_quote_list'));
        
        add_action('wp_ajax_remove_from_quote_list', array($this, 'remove_from_quote_list'));
        add_action('wp_ajax_nopriv_remove_from_quote_list', array($this, 'remove_from_quote_list'));
        
        add_action('wp_ajax_get_quote_list', array($this, 'get_quote_list'));
        add_action('wp_ajax_nopriv_get_quote_list', array($this, 'get_quote_list'));
        
        add_action('wp_ajax_clear_quote_list', array($this, 'clear_quote_list'));
        add_action('wp_ajax_nopriv_clear_quote_list', array($this, 'clear_quote_list'));
    }
    
    public function add_to_quote_list() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'product_library_nonce')) {
            wp_die('Security check failed');
        }
        
        $product_id = intval($_POST['product_id']);
        $product_title = sanitize_text_field($_POST['product_title']);
        $product_number = sanitize_text_field($_POST['product_number']);
        
        if (!$product_id) {
            wp_send_json_error('Invalid product ID');
        }
        
        // Get current quote list from cookie
        $quote_list = $this->get_quote_list_from_cookie();
        
        // Check if product already exists in quote
        $product_exists = false;
        foreach ($quote_list as $item) {
            if ($item['id'] == $product_id) {
                $product_exists = true;
                break;
            }
        }
        
        if (!$product_exists) {
            $quote_list[] = array(
                'id' => $product_id,
                'title' => $product_title,
                'product_number' => $product_number,
                'added_date' => current_time('mysql')
            );
            
            // Save to cookie (expires in 30 days)
            setcookie('product_quote_list', json_encode($quote_list), time() + (30 * 24 * 60 * 60), '/');
            
            wp_send_json_success(array(
                'message' => 'Product added to quote list',
                'count' => count($quote_list)
            ));
        } else {
            wp_send_json_error('Product already in quote list');
        }
    }
    
    public function remove_from_quote_list() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'product_library_nonce')) {
            wp_die('Security check failed');
        }
        
        $product_id = intval($_POST['product_id']);
        
        if (!$product_id) {
            wp_send_json_error('Invalid product ID');
        }
        
        // Get current quote list from cookie
        $quote_list = $this->get_quote_list_from_cookie();
        
        // Remove product from list
        $quote_list = array_filter($quote_list, function($item) use ($product_id) {
            return $item['id'] != $product_id;
        });
        
        // Reset array keys
        $quote_list = array_values($quote_list);
        
        // Save to cookie
        setcookie('product_quote_list', json_encode($quote_list), time() + (30 * 24 * 60 * 60), '/');
        
        wp_send_json_success(array(
            'message' => 'Product removed from quote list',
            'count' => count($quote_list)
        ));
    }
    
    public function get_quote_list() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'product_library_nonce')) {
            wp_die('Security check failed');
        }
        
        $quote_list = $this->get_quote_list_from_cookie();
        
        wp_send_json_success(array(
            'quote_list' => $quote_list,
            'count' => count($quote_list)
        ));
    }
    
    public function clear_quote_list() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'product_library_nonce')) {
            wp_die('Security check failed');
        }
        
        // Clear cookie
        setcookie('product_quote_list', '', time() - 3600, '/');
        
        wp_send_json_success(array(
            'message' => 'Quote list cleared',
            'count' => 0
        ));
    }
    
    public function submit_quote() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'product_library_nonce')) {
            wp_die('Security check failed');
        }
        
        // Sanitize form data
        $first_name = sanitize_text_field($_POST['first_name']);
        $last_name = sanitize_text_field($_POST['last_name']);
        $company = sanitize_text_field($_POST['company']);
        $email = sanitize_email($_POST['email']);
        $phone = sanitize_text_field($_POST['phone']);
        $message = sanitize_textarea_field($_POST['message']);
        $products_json = sanitize_textarea_field($_POST['products']);
        
        // Validate required fields
        $errors = array();
        
        if (empty($first_name)) {
            $errors[] = 'First name is required';
        }
        
        if (empty($last_name)) {
            $errors[] = 'Last name is required';
        }
        
        if (empty($company)) {
            $errors[] = 'Company name is required';
        }
        
        if (empty($email) || !is_email($email)) {
            $errors[] = 'Valid email is required';
        }
        
        if (empty($phone)) {
            $errors[] = 'Phone number is required';
        }
        
        // Handle products data
        $products = array();
        if (empty($products_json)) {
            // Try to get products from cookie as fallback
            $cookie_products = $this->get_quote_list_from_cookie();
            if (!empty($cookie_products)) {
                $products = $cookie_products;
                $products_json = json_encode($products);
            } else {
                $errors[] = 'No products selected for quote';
            }
        } else {
            // Decode products JSON
            $products = json_decode($products_json, true);
            if (!$products || !is_array($products) || empty($products)) {
                // Try to get products from cookie as fallback
                $cookie_products = $this->get_quote_list_from_cookie();
                if (!empty($cookie_products)) {
                    $products = $cookie_products;
                    $products_json = json_encode($products);
                } else {
                    $errors[] = 'No valid products data found';
                }
            }
        }
        
        if (!empty($errors)) {
            wp_send_json_error(array('errors' => $errors));
        }
        
        // Create quote post
        $quote_title = sprintf('Quote Request - %s %s - %s', $first_name, $last_name, date('Y-m-d H:i:s'));
        
        // Build post content with product names and links
        $post_content = "<h3>Customer Information:</h3>\n";
        $post_content .= "<p><strong>Name:</strong> {$first_name} {$last_name}</p>\n";
        $post_content .= "<p><strong>Company:</strong> {$company}</p>\n";
        $post_content .= "<p><strong>Email:</strong> {$email}</p>\n";
        $post_content .= "<p><strong>Phone:</strong> {$phone}</p>\n";
        
        if (!empty($message)) {
            $post_content .= "<p><strong>Message:</strong> {$message}</p>\n";
        }
        
        $post_content .= "\n<h3>Requested Products:</h3>\n<ul>\n";
        
        foreach ($products as $product) {
            $product_link = get_permalink($product['id']);
            $product_title = $product['title'];
            
            if ($product_link) {
                $post_content .= "<li><a href='{$product_link}' target='_blank'>{$product_title}</a></li>\n";
            } else {
                $post_content .= "<li>{$product_title}</li>\n";
            }
        }
        
        $post_content .= "</ul>\n";
        
        $quote_data = array(
            'post_title' => $quote_title,
            'post_type' => 'product_quote',
            'post_status' => 'publish',
            'post_content' => $post_content
        );
        
        $quote_id = wp_insert_post($quote_data);
        
        if (is_wp_error($quote_id)) {
            wp_send_json_error(array('errors' => array('Failed to create quote')));
        }
        
        // Send confirmation email (optional)
        $this->send_quote_confirmation_email($email, $first_name, $quote_id, $products);
        
        // Clear quote list cookie
        setcookie('product_quote_list', '', time() - 3600, '/');
        
        // Get configured page URLs for potential redirect
        $product_library_url = ProductLibrary_Admin::get_product_library_url();
        $quote_form_url = ProductLibrary_Admin::get_quote_form_url();
        
        wp_send_json_success(array(
            'message' => 'Quote submitted successfully! We will contact you soon.',
            'quote_id' => $quote_id,
            'redirect_url' => $product_library_url ?: home_url(), // Fallback to home if not configured
            'quote_form_url' => $quote_form_url // Available for frontend use
        ));
    }
    
    private function get_quote_list_from_cookie() {
        if (isset($_COOKIE['product_quote_list'])) {
            $quote_list = json_decode(stripslashes($_COOKIE['product_quote_list']), true);
            return is_array($quote_list) ? $quote_list : array();
        }
        return array();
    }
    
    private function send_quote_confirmation_email($email, $first_name, $quote_id, $products) {
        $subject = 'Quote Request Confirmation - #' . $quote_id;
        $site_name = get_bloginfo('name');
        
        $message = sprintf(
            "Dear %s,\n\n" .
            "Thank you for your quote request. We have received your inquiry and will contact you soon.\n\n" .
            "Quote ID: #%d\n" .
            "Products requested: %d items\n\n" .
            "We will review your request and get back to you within 24 hours.\n\n" .
            "Best regards,\n%s Team",
            $first_name,
            $quote_id,
            count($products),
            $site_name
        );
        
        $headers = array(
            'Content-Type: text/plain; charset=UTF-8'
        );

        wp_mail($email, $subject, $message, $headers);

        // Also send notification to admin
        $admin_email = get_option('admin_email');
        $admin_subject = 'New Quote Request - #' . $quote_id;
        $admin_message = sprintf(
            "New quote request received:\n\n" .
            "Quote ID: #%d\n" .
            "Customer: %s\n" .
            "Email: %s\n" .
            "Products: %d items\n\n" .
            "View quote in admin: %s",
            $quote_id,
            $first_name,
            $email,
            count($products),
            admin_url('post.php?post=' . $quote_id . '&action=edit')
        );
        
        wp_mail($admin_email, $admin_subject, $admin_message, $headers);
    }
}
