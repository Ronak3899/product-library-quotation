# Product Library Plugin - Installation Guide

## Quick Installation

1. **Download** the plugin files
2. **Upload** the `product-library` folder to `/wp-content/plugins/`
3. **Activate** the plugin in WordPress Admin > Plugins
4. **Configure** the plugin settings

## Step-by-Step Installation

### 1. Upload Plugin Files

- Upload the `product-library` folder to your WordPress installation's `/wp-content/plugins/` directory
- Ensure all files maintain their directory structure

### 2. Activate Plugin

- Go to WordPress Admin > Plugins
- Find "Product Library" in the list
- Click "Activate"

### 3. Initial Configuration

After activation, you'll see a new "Product Library Items" menu in your WordPress admin.

#### Configure Shortcode Settings
1. Go to **Product Library Items > Shortcode Settings**
2. Create pages for:
   - Product Library (add shortcode: `[product_library]`)
   - Quote Form (add shortcode: `[quote_form]`)
3. Configure which pages use which shortcodes

#### Set Up Product Categories
1. Go to **Product Library Items > Product Types**
2. Add your product categories (supports hierarchical structure)
3. Go to **Product Library Items > Product Locations**
4. Add location categories if needed

### 4. Add Your First Product

1. Go to **Product Library Items > Add New**
2. Fill in:
   - Product title
   - Description
   - Featured image
   - Select product type
   - Select product location (if applicable)
3. Click "Publish"

### 5. Display Products on Your Site

Add the shortcode `[product_library]` to any page or post where you want to display your product catalog.



## File Permissions

Ensure your web server has proper read/write permissions for:
- Plugin directory: `/wp-content/plugins/product-library/`
- WordPress uploads directory (for product images)

## Server Requirements

- WordPress 5.0+
- PHP 7.4+
- MySQL 5.6+

## Troubleshooting Installation

### Plugin Not Showing Up
- Check file permissions
- Verify all files were uploaded correctly
- Check error logs for PHP errors

### Cannot Activate Plugin
- Check PHP version compatibility
- Review WordPress error logs
- Ensure no conflicting plugins

### Products Not Displaying
- Verify shortcode is placed correctly
- Check if custom post types are registered (may require permalink refresh)
- Go to Settings > Permalinks and click "Save Changes"

## Post-Installation Steps

1. **Flush Permalinks**: Go to Settings > Permalinks and click "Save Changes"
2. **Test Functionality**: Add a test product and verify it displays on your page
3. **Configure Styling**: Customize CSS if needed to match your theme
4. **Set Up Quote Form**: Create a dedicated quote page with `[quote_form]` shortcode

## Need Help?

- Check the main README.md file for detailed documentation
- Review troubleshooting section in README.md
- Verify all requirements are met
- Check WordPress and PHP error logs 