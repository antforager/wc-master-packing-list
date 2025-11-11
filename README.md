# WooCommerce Master Packing List

A simple WordPress plugin that creates a master packing list for all WooCommerce orders with "Processing" status. This helps you gather all ordered items in one consolidated list for efficient packing and distribution.

## Features

- **Automatic Aggregation**: Combines all items from processing orders into a single list
- **Total Quantities**: Shows total quantity needed for each product across all orders
- **Order References**: Displays which order numbers need each item
- **Print Support**: Print-optimized layout for physical packing lists
- **PDF Export**: Download as HTML file (can be saved as PDF from browser)
- **Simple Interface**: Clean, straightforward design with no unnecessary features

## Installation

1. Download or clone this repository
2. Upload the `wc-master-packing-list` folder to `/wp-content/plugins/` directory
3. Activate the plugin through the 'Plugins' menu in WordPress
4. Make sure WooCommerce is installed and active

## Usage

1. Go to **WooCommerce → Packing List** in your WordPress admin
2. The page will automatically display all items from orders with "Processing" status
3. Items are aggregated by product with total quantities
4. Use the **Print** button to print the list
5. Use the **Export PDF** button to download an HTML file (you can save as PDF from your browser)
6. Use the **Refresh** button to update the list with latest orders

## What Gets Displayed

The packing list shows:
- **SKU**: Product SKU (if available)
- **Product Name**: Full product name including variations
- **Total Quantity**: Combined quantity needed across all orders
- **Order #s**: List of order numbers that need this item

## Requirements

- WordPress 5.8 or higher
- PHP 7.4 or higher
- WooCommerce 5.0 or higher

## License

GPL v2 or later

## Support

For issues or questions, please use the GitHub issues page.
