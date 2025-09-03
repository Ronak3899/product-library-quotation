<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div id="quote-form-container" class="quote-form-container">
    <div class="quote-form-header">
        <h2>Request a Quote</h2>
        <p>Please fill out the form below and we'll get back to you with a detailed quote.</p>
    </div>

    <div id="quote-form-messages" class="quote-form-messages"></div>

    <form id="product-quote-form" class="product-quote-form">
        
        <div class="form-section">
            <h3>Your Information</h3>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="quote_first_name">First Name <span class="required">*</span></label>
                    <input type="text" id="quote_first_name" name="first_name" required>
                </div>
                
                <div class="form-group">
                    <label for="quote_last_name">Last Name <span class="required">*</span></label>
                    <input type="text" id="quote_last_name" name="last_name" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="quote_company">Company Name <span class="required">*</span></label>
                    <input type="text" id="quote_company" name="company" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="quote_email">Email Address <span class="required">*</span></label>
                    <input type="email" id="quote_email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="quote_phone">Phone Number <span class="required">*</span></label>
                    <input type="tel" id="quote_phone" name="phone" required>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>Selected Products</h3>
            <div id="quote-products-list" class="quote-products-list">
                <div class="no-products-message">
                    <p>No products selected. <a href="#" id="browse-products-link">Browse products</a> to add items to your quote.</p>
                </div>
            </div>
        </div>

        <div class="form-section">
            <h3>Additional Information</h3>
            
            <div class="form-group">
                <label for="quote_message">Message (Optional)</label>
                <textarea id="quote_message" name="message" rows="4" placeholder="Please provide any additional details about your requirements..."></textarea>
            </div>
        </div>

        <div class="form-section">
            <div class="form-actions">
                <button type="submit" id="submit-quote" class="btn btn-primary btn-large">
                    Submit Quote Request
                </button>
            </div>
        </div>

        <input type="hidden" id="quote_products_data" name="products" value="">
        
    </form>
</div>

<!-- Success Modal -->
<div id="quote-success-modal" class="quote-success-modal" style="display: none;">
    <div class="modal-overlay"></div>
    <div class="modal-content">
        <div class="success-icon">✓</div>
        <h3>Quote Request Submitted!</h3>
        <p>Thank you for your quote request. We have received your inquiry and will contact you within 24 hours.</p>
        <div class="success-details">
            <p><strong>Quote ID:</strong> <span id="success-quote-id"></span></p>
            <p><strong>Email:</strong> <span id="success-email"></span></p>
        </div>
        <div class="modal-actions">
            <button id="close-success-modal" class="btn btn-primary">Close</button>
            <button id="submit-another-quote" class="btn btn-secondary">Submit Another Quote</button>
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
        quoteFormUrl: '<?php echo esc_js($quote_form_url); ?>',
        productLibraryUrl: '<?php echo esc_js($product_library_url); ?>'
    };
</script>
<script type="text/javascript">
jQuery(document).ready(function($) {
    var quoteForm = {
        
        init: function() {
            this.loadQuoteProducts();
            this.bindEvents();
        },
        
        bindEvents: function() {
            $('#product-quote-form').on('submit', this.submitQuote);
            $('#browse-products-link').on('click', this.browseProducts);
            $('#close-success-modal').on('click', this.closeSuccessModal);
            $('#submit-another-quote').on('click', this.submitAnotherQuote);
            
            // Remove product from list
            $(document).on('click', '.remove-product', this.removeProduct);
        },
        
        loadQuoteProducts: function() {
            $.post(product_library_ajax.ajax_url, {
                action: 'get_quote_list',
                nonce: product_library_ajax.nonce
            }, function(response) {
                if (response.success) {
                    quoteForm.displayProducts(response.data.quote_list);
                }
            });
        },
        
        displayProducts: function(products) {
            var html = '';
            
            if (products.length > 0 ) {
                html = '<div class="selected-products">';
                
                $.each(products, function(index, product) {
                    html += '<div class="product-item" data-product-id="' + product.id + '">';
                    html += '<div class="product-info">';
                    html += '<h4>' + product.title + '</h4>';
                    if (product.product_number) {
                        html += '<p class="product-number">Product #: ' + product.product_number + '</p>';
                    }
                    html += '<p class="added-date">Added: ' + product.added_date + '</p>';
                    html += '</div>';
                    html += '<div class="product-actions">';
                    html += '<button type="button" class="remove-product btn-link" data-product-id="' + product.id + '">Remove</button>';
                    html += '</div>';
                    html += '</div>';
                });
                
                html += '</div>';
            } else {
                html = '<div class="no-products-message"><p>No products selected. <a href="'+window.productLibraryConfig.productLibraryUrl+'" id="browse-products-link">Browse products</a> to add items to your quote.</p></div>';
            }
            
            $('#quote-products-list').html(html);
            $('#quote_products_data').val(JSON.stringify(products));
        },
        
        removeProduct: function(e) {
            e.preventDefault();
            
            var productId = $(this).data('product-id');
            var $productItem = $(this).closest('.product-item');
            
            // Remove from server first
            $.post(product_library_ajax.ajax_url, {
                action: 'remove_from_quote_list',
                product_id: productId,
                nonce: product_library_ajax.nonce
            }, function(response) {
                if (response.success) {
                    // Remove from DOM with animation
                    $productItem.fadeOut(300, function() {
                        $(this).remove();
                        
                        // Update products data for form submission
                        quoteForm.loadQuoteProducts();
                    });
                    
                    // Update quote cart count if it exists
                    if ($('#quote-cart-count').length) {
                        $('#quote-cart-count').text(response.data.count);
                    }
                } else {
                    // Show error if removal failed
                    alert('Failed to remove product. Please try again.');
                }
            }).fail(function() {
                // Show error if AJAX failed
                alert('Error occurred while removing product. Please try again.');
            });
        },
        
        addMoreProducts: function(e) {
            e.preventDefault();
            // Scroll to products section or redirect to products page
            window.location.href = '#product-library';
        },
        
        browseProducts: function(e) {
            e.preventDefault();
            // Scroll to products section or redirect to products page  
            window.location.href = '#product-library';
        },
        
        submitQuote: function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var $submitBtn = $('#submit-quote');
            var $messages = $('#quote-form-messages');
            
            // Clear previous messages
            $messages.empty();
            
            // Disable submit button
            $submitBtn.prop('disabled', true).text('Submitting...');
            
            var formData = {
                action: 'submit_quote',
                first_name: $('#quote_first_name').val(),
                last_name: $('#quote_last_name').val(),
                company: $('#quote_company').val(),
                email: $('#quote_email').val(),
                phone: $('#quote_phone').val(),
                message: $('#quote_message').val(),
                products: $('#quote_products_data').val(),
                nonce: product_library_ajax.nonce
            };
            
            $.post(product_library_ajax.ajax_url, formData, function(response) {
                if (response.success) {
                    quoteForm.showSuccessModal(response.data.quote_id, formData.email);
                    $form[0].reset();
                    $('#quote_products_data').val('');
                    quoteForm.loadQuoteProducts();
                } else {
                    var errorHtml = '<div class="error-message"><ul>';
                    if (response.data && response.data.errors) {
                        $.each(response.data.errors, function(index, error) {
                            errorHtml += '<li>' + error + '</li>';
                        });
                    } else {
                        errorHtml += '<li>An error occurred. Please try again.</li>';
                    }
                    errorHtml += '</ul></div>';
                    $messages.html(errorHtml);
                    
                    // Scroll to messages
                    $('html, body').animate({
                        scrollTop: $messages.offset().top - 100
                    }, 500);
                }
            }).always(function() {
                $submitBtn.prop('disabled', false).text('Submit Quote Request');
            });
        },
        
        showSuccessModal: function(quoteId, email) {
            $('#success-quote-id').text('#' + quoteId);
            $('#success-email').text(email);
            $('#quote-success-modal').fadeIn();
        },
        
        closeSuccessModal: function(e) {
            e.preventDefault();
            $('#quote-success-modal').fadeOut();
            location.reload();
        },
        
        submitAnotherQuote: function(e) {
            e.preventDefault();
            $('#quote-success-modal').fadeOut();
            $('html, body').animate({
                scrollTop: $('#quote-form-container').offset().top - 100
            }, 500);
        },
        
        clearForm: function(e) {
            e.preventDefault();
            
            if (confirm('Are you sure you want to clear the form? This will not remove products from your quote list.')) {
                $('#product-quote-form')[0].reset();
                $('#quote-form-messages').empty();
            }
        }
    };
    
    // Initialize quote form
    quoteForm.init();
});
</script>

