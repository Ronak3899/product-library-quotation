jQuery(document).ready(function($) {
    'use strict';
    
    var ProductLibrary = {
        
        // Configuration
        config: {
            currentPage: 1,
            maxPages: 1,
            postsPerPage: 16,
            isLoading: false,
            quoteCount: 0
        },
        
        // Initialize the library
        init: function() {
            this.initializeConfiguration();
            this.bindEvents();
        },
        
        // Initialize configuration from global variable
        initializeConfiguration: function() {
            if (typeof window.productLibraryConfig !== 'undefined') {
                this.config.postsPerPage = window.productLibraryConfig.postsPerPage;
            }
            
            // Initialize pagination from load more button data attributes
            var $loadMoreBtn = $('#load-more-products');
            if ($loadMoreBtn.length) {
                this.config.currentPage = parseInt($loadMoreBtn.data('page')) || 1;
                this.config.maxPages = parseInt($loadMoreBtn.data('max-pages')) || 1;
                this.config.postsPerPage = parseInt($loadMoreBtn.data('posts-per-page')) || this.config.postsPerPage;
            }
        },
        
        // Bind event handlers
        bindEvents: function() {
            // Filter events
            $('#apply-filters').on('click', this.applyFilters.bind(this));
            $('#clear-filters').on('click', this.clearFilters.bind(this));
            $('#product-search').on('keyup', this.debounce(this.handleSearch.bind(this), 500));
            $('.filter-checkbox').on('change', this.handleFilterChange.bind(this));
            
            // Load more products
            $('#load-more-products').on('click', this.loadMoreProducts.bind(this));
            
            // Product modal events
            $(document).on('click', '.view-product', this.openProductModal.bind(this));
            $(document).on('click', '.modal-close, .product-modal, .quote-cart-modal, .quote-success-modal', this.closeModal.bind(this));
            $(document).on('click', '.modal-content', function(e) {
                e.stopPropagation();
            });
            
            // Quote events
            $(document).on('click', '.add-to-quote, .add-to-quote-modal', this.addToQuote.bind(this));
            $(document).on('click', '#quote-cart', this.openQuoteCart.bind(this));
            $(document).on('click', '#clear-quote-cart', this.clearQuoteCart.bind(this));
            $(document).on('click', '#proceed-to-quote', this.proceedToQuote.bind(this));
            
            // Mobile filter toggle
            $('#mobile-filter-toggle').on('click', this.toggleMobileFilters.bind(this));
            $('#close-filters').on('click', function() {
                $('.product-filters-sidebar').removeClass('mobile-open');
            });
            // ESC key to close modals
            $(document).on('keyup', this.handleEscKey.bind(this));
        },
        
        // Handle search input
        handleSearch: function() {
            this.applyFilters();
        },
        
        // Handle filter change
        handleFilterChange: function() {
            // Auto-apply filters when dropdowns change
            this.applyFilters();
        },
        
        // Apply filters
        applyFilters: function() {
            if (this.config.isLoading) return;
            
            this.config.isLoading = true;
            this.showLoading();
            $('#products-grid').hide();
            $('#load-more-products').hide();
            var filterData = this.getFilterData();
            
            $.ajax({
                url: product_library_ajax.ajax_url,
                type: 'POST',
                data: filterData,
                success: this.handleFilterResponse.bind(this),
                error: this.handleFilterError.bind(this),
                complete: function() {
                    this.config.isLoading = false;
                    this.hideLoading();
                    $('#products-grid').show();
                    $('#load-more-products').show();
                }.bind(this)
            });
        },
        
        // Get filter data
        getFilterData: function() {
            var selectedTypes = [];
            var selectedLocations = [];
            
            // Get selected product types
            $('input[name="product_type[]"]:checked').each(function() {
                selectedTypes.push($(this).val());
            });
            
            // Get selected product locations
            $('input[name="product_location[]"]:checked').each(function() {
                selectedLocations.push($(this).val());
            });
            
            return {
                action: 'filter_products',
                search: $('#product-search').val(),
                types: selectedTypes,
                locations: selectedLocations,
                posts_per_page: this.config.postsPerPage,
                nonce: product_library_ajax.nonce
            };
        },
        
        // Handle filter response
        handleFilterResponse: function(response) {
            if (response.success) {
                $('#products-grid').html(response.html);
                $('#products-count').text(response.found_posts);
                
                this.config.currentPage = response.current_page;
                this.config.maxPages = response.max_pages;
                
                this.updateLoadMoreButton();
                this.scrollToResults();
            } else {
                this.showError('Failed to load products. Please try again.');
            }
        },
        
        // Handle filter error
        handleFilterError: function() {
            this.showError('An error occurred while filtering products. Please try again.');
        },
        
        // Clear filters
        clearFilters: function() {
            $('#product-search').val('');
            $('.filter-checkbox').prop('checked', false);
            this.applyFilters();
        },
        
        // Load more products
        loadMoreProducts: function() {
            if (this.config.isLoading) {
                return;
            }
            
            if (this.config.currentPage >= this.config.maxPages) {
                return;
            }
            
            this.config.isLoading = true;
            var $loadMoreBtn = $('#load-more-products');
            $loadMoreBtn.prop('disabled', true).text('Loading...');
            
            var filterData = this.getFilterData();
            filterData.action = 'load_more_products';
            filterData.paged = this.config.currentPage + 1;
            
            $.ajax({
                url: product_library_ajax.ajax_url,
                type: 'POST',
                data: filterData,
                success: this.handleLoadMoreResponse.bind(this),
                error: this.handleLoadMoreError.bind(this),
                complete: function() {
                    this.config.isLoading = false;
                    $loadMoreBtn.prop('disabled', false).text('Load More Products');
                }.bind(this)
            });
        },
        
        // Handle load more response
        handleLoadMoreResponse: function(response) {
            if (response.success) {
                $('#products-grid').append(response.html);
                this.config.currentPage = response.current_page;
                this.config.maxPages = response.max_pages;
                this.updateLoadMoreButton();
            } else {
                this.showError('Failed to load more products.');
            }
        },
        
        // Handle load more error
        handleLoadMoreError: function() {
            this.showError('An error occurred while loading more products.');
        },
        
        // Update load more button
        updateLoadMoreButton: function() {
            var $container = $('.load-more-container');
            var $button = $('#load-more-products');
            
            if (this.config.currentPage >= this.config.maxPages) {
                $container.hide();
            } else {
                $container.show();
                $button.data('page', this.config.currentPage).data('max-pages', this.config.maxPages);
            }
        },
        
        // Open product modal
        openProductModal: function(e) {
            e.preventDefault();
            
            var productId = $(e.currentTarget).data('product-id');
            
            $.ajax({
                url: product_library_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'get_product_modal',
                    product_id: productId,
                    nonce: product_library_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $('#product-modal .modal-body').html(response.data.html);
                        $('#product-modal').fadeIn(300);
                        $('body').addClass('modal-open');
                    } else {
                        this.showError('Failed to load product details.');
                    }
                }.bind(this),
                error: function() {
                    this.showError('An error occurred while loading product details.');
                }.bind(this)
            });
        },
        
        // Close modal
        closeModal: function(e) {
            if (e.target === e.currentTarget) {
                $('.product-modal, .quote-cart-modal').fadeOut(300);
                $('body').removeClass('modal-open');
            }
        },
        
        // Add to quote
        addToQuote: function(e) {
            e.preventDefault();
            
            var $button = $(e.currentTarget);
            var productId = $button.data('product-id');
            var productTitle = $button.data('product-title');
            var productNumber = $button.data('product-number');
            
            // Check if button is already "View Quote" and open quote cart
            if ($button.hasClass('view-quote')) {
                this.openQuoteCart();
                return;
            }
            
            $button.prop('disabled', true).text('Adding...');
            
            $.ajax({
                url: product_library_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'add_to_quote_list',
                    product_id: productId,
                    product_title: productTitle,
                    product_number: productNumber,
                    nonce: product_library_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        this.showSuccess('Product added to quote list!');
                        
                        // Change button to "View Quote"
                        $button.text('View Quote').removeClass('btn-secondary added').addClass('btn-primary view-quote').prop('disabled', false);
                        var $buttonCard = $('.add-to-quote[data-product-id="' + productId + '"]');
                        $buttonCard.text('View Quote').removeClass('btn-secondary added').addClass('btn-primary view-quote').prop('disabled', false);
                    } else {
                        this.showError(response.data || 'Failed to add product to quote.');
                        $button.prop('disabled', false).text('Add to Quote');
                    }
                }.bind(this),
                error: function() {
                    this.showError('An error occurred while adding product to quote.');
                    $button.prop('disabled', false).text('Add to Quote');
                }.bind(this)
            });
        },
        
        // Open quote cart
        openQuoteCart: function() {
            $.ajax({
                url: product_library_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'get_quote_list',
                    nonce: product_library_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        this.displayQuoteCart(response.data.quote_list);
                        $('#quote-cart-modal').fadeIn(300);
                        $('body').addClass('modal-open');
                    }
                }.bind(this)
            });
        },
        
        // Display quote cart
        displayQuoteCart: function(products) {
            var html = '';
            
            if (products.length === 0) {
                html = '<div class="empty-cart"><p>Your quote list is empty.</p></div>';
            } else {
                html = '<div class="quote-items">';
                
                $.each(products, function(index, product) {
                    html += '<div class="quote-item" data-product-id="' + product.id + '">';
                    html += '<div class="item-info">';
                    html += '<h4>' + product.title + '</h4>';
                    if (product.product_number) {
                        html += '<p>Product #: ' + product.product_number + '</p>';
                    }
                    html += '</div>';
                    html += '<div class="item-actions">';
                    html += '<button class="remove-from-quote btn-link" data-product-id="' + product.id + '">Remove</button>';
                    html += '</div>';
                    html += '</div>';
                });
                
                html += '</div>';
            }
            
            $('#quote-cart-items').html(html);
            
            // Bind remove handlers
            $('.remove-from-quote').on('click', this.removeFromQuote.bind(this));
        },
        
        // Remove from quote
        removeFromQuote: function(e) {
            e.preventDefault();
            
            var productId = $(e.currentTarget).data('product-id');
            var $button = $('.add-to-quote[data-product-id="' + productId + '"]');
            $button.removeClass('btn-primary view-quote').addClass('btn-secondary').text('Add to Quote');

            $.ajax({
                url: product_library_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'remove_from_quote_list',
                    product_id: productId,
                    nonce: product_library_ajax.nonce
                },
                success: function(response) {
                    if (response.success) {
                        $(e.currentTarget).closest('.quote-item').fadeOut(300, function() {
                            $(this).remove();
                            
                            // Update display if empty
                            if ($('.quote-item').length === 0) {
                                $('#quote-cart-items').html('<div class="empty-cart"><p>Your quote list is empty.</p></div>');
                            }
                        });
                    }
                }.bind(this)
            });
        },
        
        // Clear quote cart
        clearQuoteCart: function() {
            if (confirm('Are you sure you want to clear all items from your quote list?')) {
                $.ajax({
                    url: product_library_ajax.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'clear_quote_list',
                        nonce: product_library_ajax.nonce
                    },
                    success: function(response) {
                        $('.add-to-quote').removeClass('btn-primary view-quote').addClass('btn-secondary').text('Add to Quote');;
                        if (response.success) {
                            $('#quote-cart-items').html('<div class="empty-cart"><p>Your quote list is empty.</p></div>');
                        }
                    }.bind(this)
                });
            }
        },
        
        // Proceed to quote
        proceedToQuote: function() {
            // Close modal and redirect/scroll to quote form
            $('.quote-cart-modal').fadeOut(300);
            $('body').removeClass('modal-open');
            
            // You can implement navigation to quote form here
            // For example, scroll to quote form section or redirect to quote page
            if ($('#quote-form-container').length) {
                $('html, body').animate({
                    scrollTop: $('#quote-form-container').offset().top - 100
                }, 1000);
            } else {
                // Redirect to quote form page
                window.location.href = window.productLibraryConfig.quoteFormUrl; // Adjust URL as needed
            }
        },       
        
        // Toggle mobile filters
        toggleMobileFilters: function() {
            $('.product-filters-sidebar').toggleClass('mobile-open');
            $('#close-filters').show();
        },
        
        // Handle ESC key
        handleEscKey: function(e) {
            if (e.keyCode === 27) { // ESC key
                $('.product-modal, .quote-cart-modal').fadeOut(300);
                $('body').removeClass('modal-open');
            }
        },
        
        // Show loading indicator
        showLoading: function() {
            $('#loading-indicator').show();
        },
        
        // Hide loading indicator
        hideLoading: function() {
            $('#loading-indicator').hide();
        },
        
        // Scroll to results
        scrollToResults: function() {
            if ($(window).width() <= 768) {
                $('html, body').animate({
                    scrollTop: $('#products-grid').offset().top - 100
                }, 500);
            }
        },
        
        // Show success message
        showSuccess: function(message) {
            this.showNotification(message, 'success');
        },
        
        // Show error message
        showError: function(message) {
            this.showNotification(message, 'error');
        },
        
        // Show notification
        showNotification: function(message, type) {
            var $notification = $('<div class="product-library-notification ' + type + '">' + message + '</div>');
            
            $('body').append($notification);
            
            setTimeout(function() {
                $notification.addClass('show');
            }, 100);
            
            setTimeout(function() {
                $notification.removeClass('show');
                setTimeout(function() {
                    $notification.remove();
                }, 300);
            }, 3000);
        },
        
        // Debounce function
        debounce: function(func, wait, immediate) {
            var timeout;
            return function() {
                var context = this, args = arguments;
                var later = function() {
                    timeout = null;
                    if (!immediate) func.apply(context, args);
                };
                var callNow = immediate && !timeout;
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
                if (callNow) func.apply(context, args);
            };
        }
    };
    
    // Initialize the product library
    ProductLibrary.init();
    
    // Make it globally accessible
    window.ProductLibrary = ProductLibrary;


});
