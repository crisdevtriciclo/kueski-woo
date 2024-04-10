<?php
/**
 * Plugin Name: KueskiPay Gateway 
 * Plugin URI: https://www.kueskipay.com/
 * Description: Kueski plugin for WooCommerce
 * Author: Lievant
 * Author URI: http://lievant.com/
 * Version: 1.3.2
 * License: Commercial use allowed (Non-assignable & non-transferable), can modify source-code but cannot distribute modifications (derivative works).
 * Text Domain: woocommerce-kueski
 * Domain Path: /languages/
 * Requires at least: 6.1
 * Tested up to: 6.4.3
 * Requires PHP: 7.4
 * WC requires at least: 3.9
 * WC tested up to: 8.7.0
 */


add_filter( 'woocommerce_payment_gateways',  'add_gateway'  );

function add_gateway($gateways) {
  $gateways[] = 'WC_Kueski_Gateway';
  return $gateways;
}


add_action('plugins_loaded', 'kueski_init_gateway_class' );
function kueski_init_gateway_class(){
    if (!class_exists('WC_Payment_Gateway'))
        return; // if the WC payment gateway class 

    include(plugin_dir_path(__FILE__) . 'includes/class-wc-kueski-gateway.php');
}

/**
 * Custom function to declare compatibility with cart_checkout_blocks feature 
*/
function kueski_cart_checkout_blocks_compatibility() {
    // Check if the required class exists
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        // Declare compatibility for 'cart_checkout_blocks'
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
}
// Hook the custom function to the 'before_woocommerce_init' action
add_action('before_woocommerce_init', 'kueski_cart_checkout_blocks_compatibility');

add_action( 'woocommerce_blocks_loaded', 'kueski_register_order_approval_payment_method_type' );

function kueski_register_order_approval_payment_method_type() {
    // Check if the required class exists
    if ( !class_exists( 'Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
        return;
    }

    // Include the custom Blocks Checkout class
    require_once plugin_dir_path(__FILE__) . 'includes/class-wc-kueski-gateway-blocks.php';

    // Hook the registration function to the 'woocommerce_blocks_payment_method_type_registration' action
    add_action(
        'woocommerce_blocks_payment_method_type_registration',
        function( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
            // Register an instance of WC_Kueski_Gateway_Blocks
            $payment_method_registry->register( new WC_Kueski_Gateway_Blocks );
        }
    );
}
