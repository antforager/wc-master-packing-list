<?php
/**
 * Plugin Name: WooCommerce Master Packing List
 * Plugin URI: https://github.com/antforager/wc-master-packing-list
 * Description: Creates a master packing list for all processing orders to help gather and distribute items efficiently.
 * Version: 1.0.0
 * Author: antforager
 * Text Domain: wc-master-packing-list
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WC_MPL_VERSION', '1.0.0');
define('WC_MPL_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WC_MPL_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WC_MPL_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Plugin Class
 */
class WC_Master_Packing_List {

    /**
     * Single instance of the class
     */
    private static $instance = null;

    /**
     * Get single instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        // Check if WooCommerce is active
        add_action('plugins_loaded', array($this, 'check_woocommerce'));

        // Initialize plugin
        add_action('init', array($this, 'init'));

        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));

        // Enqueue scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        // Handle PDF export
        add_action('admin_init', array($this, 'handle_pdf_export'));
    }

    /**
     * Check if WooCommerce is active
     */
    public function check_woocommerce() {
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }
    }

    /**
     * Display notice if WooCommerce is not active
     */
    public function woocommerce_missing_notice() {
        ?>
        <div class="error">
            <p><?php esc_html_e('WooCommerce Master Packing List requires WooCommerce to be installed and active.', 'wc-master-packing-list'); ?></p>
        </div>
        <?php
    }

    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('wc-master-packing-list', false, dirname(WC_MPL_PLUGIN_BASENAME) . '/languages');
    }

    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'woocommerce',
            __('Master Packing List', 'wc-master-packing-list'),
            __('Packing List', 'wc-master-packing-list'),
            'manage_woocommerce',
            'wc-master-packing-list',
            array($this, 'render_admin_page')
        );
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Only load on our plugin page
        if ('woocommerce_page_wc-master-packing-list' !== $hook) {
            return;
        }

        wp_enqueue_style(
            'wc-mpl-admin',
            WC_MPL_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            WC_MPL_VERSION
        );
    }

    /**
     * Get processing orders
     */
    public function get_processing_orders() {
        $args = array(
            'status' => 'processing',
            'limit' => -1, // Get all orders
            'orderby' => 'date',
            'order' => 'ASC',
        );

        return wc_get_orders($args);
    }

    /**
     * Aggregate items from orders
     */
    public function aggregate_order_items($orders) {
        $aggregated_items = array();

        foreach ($orders as $order) {
            foreach ($order->get_items() as $item_id => $item) {
                $product = $item->get_product();

                if (!$product) {
                    continue;
                }

                $product_id = $product->get_id();
                $variation_id = $item->get_variation_id();

                // Use variation ID if available, otherwise product ID
                $key = $variation_id ? $variation_id : $product_id;

                if (!isset($aggregated_items[$key])) {
                    $aggregated_items[$key] = array(
                        'product_id' => $product_id,
                        'variation_id' => $variation_id,
                        'name' => $item->get_name(),
                        'sku' => $product->get_sku(),
                        'quantity' => 0,
                        'orders' => array(),
                    );
                }

                $aggregated_items[$key]['quantity'] += $item->get_quantity();
                $aggregated_items[$key]['orders'][] = array(
                    'order_id' => $order->get_id(),
                    'order_number' => $order->get_order_number(),
                    'quantity' => $item->get_quantity(),
                );
            }
        }

        // Sort by product name
        usort($aggregated_items, function($a, $b) {
            return strcmp($a['name'], $b['name']);
        });

        return $aggregated_items;
    }

    /**
     * Render admin page
     */
    public function render_admin_page() {
        ?>
        <div class="wrap wc-mpl-wrap">
            <h1><?php esc_html_e('Master Packing List', 'wc-master-packing-list'); ?></h1>

            <div class="wc-mpl-actions">
                <button onclick="window.print()" class="button button-secondary">
                    <?php esc_html_e('Print', 'wc-master-packing-list'); ?>
                </button>
                <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=wc-master-packing-list&action=export_pdf'), 'wc_mpl_export_pdf')); ?>"
                   class="button button-secondary">
                    <?php esc_html_e('Export PDF', 'wc-master-packing-list'); ?>
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=wc-master-packing-list')); ?>"
                   class="button button-secondary">
                    <?php esc_html_e('Refresh', 'wc-master-packing-list'); ?>
                </a>
            </div>

            <?php
            $orders = $this->get_processing_orders();
            $aggregated_items = $this->aggregate_order_items($orders);
            ?>

            <div class="wc-mpl-summary">
                <p>
                    <strong><?php esc_html_e('Total Orders:', 'wc-master-packing-list'); ?></strong>
                    <?php echo absint(count($orders)); ?>
                    &nbsp;&nbsp;|&nbsp;&nbsp;
                    <strong><?php esc_html_e('Total Unique Items:', 'wc-master-packing-list'); ?></strong>
                    <?php echo absint(count($aggregated_items)); ?>
                    &nbsp;&nbsp;|&nbsp;&nbsp;
                    <strong><?php esc_html_e('Generated:', 'wc-master-packing-list'); ?></strong>
                    <?php echo esc_html(current_time('F j, Y g:i a')); ?>
                </p>
            </div>

            <?php if (empty($aggregated_items)): ?>
                <div class="notice notice-info">
                    <p><?php esc_html_e('No processing orders found.', 'wc-master-packing-list'); ?></p>
                </div>
            <?php else: ?>
                <table class="wp-list-table widefat fixed striped wc-mpl-table">
                    <thead>
                        <tr>
                            <th class="wc-mpl-col-sku"><?php esc_html_e('SKU', 'wc-master-packing-list'); ?></th>
                            <th class="wc-mpl-col-name"><?php esc_html_e('Product Name', 'wc-master-packing-list'); ?></th>
                            <th class="wc-mpl-col-quantity"><?php esc_html_e('Total Quantity', 'wc-master-packing-list'); ?></th>
                            <th class="wc-mpl-col-orders"><?php esc_html_e('Order #s', 'wc-master-packing-list'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($aggregated_items as $item): ?>
                            <tr>
                                <td class="wc-mpl-col-sku">
                                    <?php echo esc_html($item['sku'] ? $item['sku'] : '—'); ?>
                                </td>
                                <td class="wc-mpl-col-name">
                                    <?php echo esc_html($item['name']); ?>
                                </td>
                                <td class="wc-mpl-col-quantity">
                                    <strong><?php echo absint($item['quantity']); ?></strong>
                                </td>
                                <td class="wc-mpl-col-orders">
                                    <?php
                                    $order_numbers = array_map(function($order_info) {
                                        return '#' . absint($order_info['order_number']);
                                    }, $item['orders']);
                                    echo esc_html(implode(', ', $order_numbers));
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Handle PDF export
     */
    public function handle_pdf_export() {
        // Sanitize and validate inputs
        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
        $action = isset($_GET['action']) ? sanitize_text_field(wp_unslash($_GET['action'])) : '';

        if ($page !== 'wc-master-packing-list') {
            return;
        }

        if ($action !== 'export_pdf') {
            return;
        }

        // Verify nonce
        if (!isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'wc_mpl_export_pdf')) {
            wp_die(__('Security check failed. Please try again.', 'wc-master-packing-list'), __('Security Error', 'wc-master-packing-list'), array('response' => 403));
        }

        // Check user capabilities
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('You do not have permission to access this page.', 'wc-master-packing-list'), __('Permission Denied', 'wc-master-packing-list'), array('response' => 403));
        }

        $this->generate_pdf();
    }

    /**
     * Generate PDF
     */
    private function generate_pdf() {
        require_once WC_MPL_PLUGIN_DIR . 'includes/class-pdf-generator.php';

        $orders = $this->get_processing_orders();
        $aggregated_items = $this->aggregate_order_items($orders);

        $pdf_generator = new WC_MPL_PDF_Generator();
        $pdf_generator->generate($orders, $aggregated_items);
    }
}

/**
 * Initialize the plugin
 */
function wc_master_packing_list() {
    return WC_Master_Packing_List::get_instance();
}

// Start the plugin
wc_master_packing_list();
