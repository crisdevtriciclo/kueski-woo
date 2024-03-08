<?php
/**
 * Plugin Name: Kueski WooCommerce App Plugin
 * Plugin URI: http://lievant.com/
 * Description: Kueski App plugin for WooCommerce
 * Author: Lievant
 * Author URI: http://lievant.com/
 * Version: 0.1.0
 * License: Commercial use allowed (Non-assignable & non-transferable), can modify source-code but cannot distribute modifications (derivative works).
 * Text Domain: woocommerce-kueski
 * Domain Path: /languages/
 */

/* ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL); */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'WC_Kueski' ) ) :

	/**
	 * WooCommerce Kueski main class.
	 */
	class WC_Kueski {

		/**
		 * Plugin version.
		 *
		 * @var string
		 */
		const VERSION = '0.1.0';

		/**
		 * Instance of this class.
		 *
		 * @var object
		 */
		protected static $instance = null;

		/**
		 * Initialize the plugin.
		 */
		private function __construct() {
			// Load plugin text domain
			add_action( 'init', array( $this, 'load_plugin_textdomain' ) );

			// Checks with WooCommerce is installed.
			if ( class_exists( 'WC_Payment_Gateway' ) ) {
				include_once 'includes/class-wc-kueski-gateway.php';
				add_filter( 'woocommerce_payment_gateways', array( $this, 'add_gateway' ) );
			} else {
				add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			}
		}

		/**
		 * Return an instance of this class.
		 *
		 * @return object A single instance of this class.
		 */
		public static function get_instance() {
			// If the single instance hasn't been set, set it now.
			if ( null == self::$instance ) {
				self::$instance = new self;
			}

			return self::$instance;
		}

		/**
		 * Load the plugin text domain for translation.
		 *
		 * @return void
		 */
		public function load_plugin_textdomain() {
			$locale = apply_filters( 'plugin_locale', get_locale(), 'woocommerce-kueski' );
			if ( !file_exists( trailingslashit( WP_LANG_DIR ) . 'plugins/woocommerce-kueski-' . $locale . '.mo' ) &&
				file_exists( dirname( plugin_basename( __FILE__ ) ) . '/languages/woocommerce-kueski-' . $locale . '.mo' ) ) {
				@copy(
					dirname( plugin_basename( __FILE__ ) ) . '/languages/woocommerce-kueski-' . $locale . '.mo',
					trailingslashit( WP_LANG_DIR ) . 'plugins/woocommerce-kueski-' . $locale . '.mo'
				);
				@copy(
					dirname( plugin_basename( __FILE__ ) ) . '/languages/woocommerce-kueski-' . $locale . '.po',
					trailingslashit( WP_LANG_DIR ) . 'plugins/woocommerce-kueski-' . $locale . '.po'
				);
			}
			load_textdomain( 'woocommerce-kueski', dirname( plugin_basename( __FILE__ ) ) . '/languages/woocommerce-kueski-' . $locale . '.mo' );
			load_plugin_textdomain( 'woocommerce-kueski', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
		}

		/**
		 * Add the gateway to WooCommerce.
		 *
		 * @param   array $methods WooCommerce payment methods.
		 *
		 * @return  array          Payment methods with Kueski.
		 */
		public function add_gateway( $methods ) {
			$instance = WC_Kueski_Gateway::get_instance();
			if ($instance->settings['enabled']) {
				if ( version_compare( self::woocommerce_instance()->version, '2.3.0', '>=' ) ) {
					$methods[] = $instance;
				} else {
					$methods[] = 'WC_Kueski_Gateway';
				}
			}
			return $methods;
		}

		/**
		 * WooCommerce fallback notice.
		 *
		 * @return  string
		 */
		public function woocommerce_missing_notice() {
			echo '<div class="error"><p>' . sprintf( __( 'WooCommerce Kueski Gateway depends on the last version of %s to work!', 'woocommerce-kueski' ), '<a href="http://wordpress.org/extend/plugins/woocommerce/">' . __( 'WooCommerce', 'woocommerce-kueski' ) . '</a>' ) . '</p></div>';
		}

		/**
		 * Backwards compatibility with version prior to 2.1.
		 *
		 * @return object Returns the main instance of WooCommerce class.
		 */
		public static function woocommerce_instance() {
			if ( function_exists( 'WC' ) ) {
				return WC();
			} else {
				global $woocommerce;
				return $woocommerce;
			}
		}
	}

	function register_kueski_order_status() {
		register_post_status( 'wc-wait-kueski-payment', array(
			'label'                     => 'Esperando pago en Kueski',
			'public'                    => true,
			'show_in_admin_status_list' => true,
			'show_in_admin_all_list'    => true,
			'exclude_from_search'       => false,
			'label_count'               => _n_noop( 'Esperando pago en Kuesk <span class="count">(%s)</span>', 'Esperando pago en Kuesk <span class="count">(%s)</span>' )
		) );
	}
	add_action( 'init', 'register_kueski_order_status' );

	function add_kueski_to_order_statuses( $order_statuses ) {
		$new_order_statuses = array();
		foreach ( $order_statuses as $key => $status ) {
			$new_order_statuses[ $key ] = $status;
			if ( 'wc-processing' === $key ) {
				$new_order_statuses['wc-wait-kueski-payment'] = 'Esperando pago en Kueski';
			}
		}
		return $new_order_statuses;
	}
	add_filter( 'wc_order_statuses', 'add_kueski_to_order_statuses' );

	function kueskiGetAllHeaders()
	{
		if (function_exists('getallheaders')) {
			return getallheaders();
		}
		$headers = array();
		$copy_server = array(
			'CONTENT_TYPE'   => 'Content-Type',
			'CONTENT_LENGTH' => 'Content-Length',
			'CONTENT_MD5'    => 'Content-Md5',
		);
		foreach ($_SERVER as $key => $value) {
			if (substr($key, 0, 5) === 'HTTP_') {
				$key = substr($key, 5);
				if (!isset($copy_server[$key]) || !isset($_SERVER[$key])) {
					$key = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', $key))));
					$headers[$key] = $value;
				}
			} elseif (isset($copy_server[$key])) {
				$headers[$copy_server[$key]] = $value;
			}
		}
		if (!isset($headers['Authorization'])) {
			if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
				$headers['Authorization'] = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
			} elseif (isset($_SERVER['PHP_AUTH_USER'])) {
				$basic_pass = isset($_SERVER['PHP_AUTH_PW']) ? $_SERVER['PHP_AUTH_PW'] : '';
				$headers['Authorization'] = 'Basic ' . base64_encode($_SERVER['PHP_AUTH_USER'] . ':' . $basic_pass);
			} elseif (isset($_SERVER['PHP_AUTH_DIGEST'])) {
				$headers['Authorization'] = $_SERVER['PHP_AUTH_DIGEST'];
			}
		}
		return $headers;
	}

	add_action( 'plugins_loaded', array( 'WC_Kueski', 'get_instance' ), 0 );
	function kueski_lv_metabox_cb() {
		$woocommerce = WC_Kueski::woocommerce_instance();
		$woocommerce->payment_gateways();
		do_action( 'woocommerce_kueski_metabox' );
	}
	function kueski_lv_metabox() {
		add_meta_box( 'kueski-metabox', __( 'Kueski Information', 'woocommerce-kueski' ), 'kueski_lv_metabox_cb', 'shop_order', 'normal', 'high' );
	}
	add_action( 'add_meta_boxes', 'kueski_lv_metabox' );

	add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'kueski_lv_add_action_links' );
	function kueski_lv_add_action_links( $links ) {
		$mylinks = array(
			'<a style="font-weight: bold;color: red" href="' . admin_url( 'admin.php?page=wc-settings&tab=checkout&section=kueski-gateway' ) . '">'.__('Setting', 'woocommerce-kueski').'</a>'
		);
		return array_merge( $links, $mylinks );
	}

	function kueski_lv_load_all() {
		WC_Kueski::get_instance();
		WC_Kueski_Gateway::get_instance();
	}
	add_action( 'woocommerce_init', 'kueski_lv_load_all' );

	function kueski_lv_check_ipn() {
		WC_Kueski::get_instance();
		$instance = WC_Kueski_Gateway::get_instance();
		$phpinput = file_get_contents("php://input");
		$headers = kueskiGetAllHeaders();
		if ($phpinput && !empty($phpinput) && isset($_GET['ipn-kueski'])) {
			WC_Kueski_Gateway::debug("Redirect\n\n".print_r($headers, true)."\n\nGET: ".print_r($_GET, true)."\n\nPOST:".print_r($_POST, true)."\n\nPHPINPUT:".$phpinput);
			$input = json_decode($phpinput, true);
			if (isset($input['order_id'])) {
				$instance->checkIpn($input);
			}
		}
	}
	add_action( 'template_redirect', 'kueski_lv_check_ipn' );

	add_filter( 'cron_schedules', function ( $schedules ) {
			$schedules['every_kueski_time'] = array(
				'interval' => 129600,
				'display'  => __( 'Every 36h' ),
			);
            $schedules['every_kueski_sync'] = array(
				'interval' => 7200,
				'display'  => __( 'Once Every 3min' ),
			);
			return $schedules;
		}
	);

    if ( ! wp_next_scheduled( 'isa_add_every_kueski_sync' ) ) {
        wp_schedule_event( time(), 'every_kueski_sync', 'isa_add_every_kueski_sync' );
    }
    
    // Hook into that action that'll fire every three minutes
    add_action( 'isa_add_every_kueski_sync', 'every_kueski_sync_event_func' );
    function every_kueski_sync_event_func() {
        WC_Kueski_Gateway::debug("Sync orders another file 6...");
        WC_Kueski_Gateway::sync_orders();
        wp_clear_scheduled_hook('isa_add_every_kueski_sync');
    }

	add_action(
		'do_kueski_check_payment',
		function ( $order_id ) {
			$order = new WC_Order( $order_id );
			$status = $order->get_status();
			if ($status == 'wait-kueski-payment' || $status == 'wc-wait-kueski-payment') {
				$order->update_status( 'failed', __( 'Kueski: Incomplete Transaction.', 'woocommerce-kueski' ) );
			}
			wp_clear_scheduled_hook( 'do_kueski_check_payment', array( (int) $order_id ) );
		}
	);

	add_action('woocommerce_before_checkout_form', 'notice');

	function notice($vali){
		wc_clear_notices();
		if($vali == 1){
			wc_print_notice('prueba', 'warning');
		}
	}

	add_action(
		'wc_ajax_kueski_create_order',
		function () {
			wc_clear_notices();
			global $woocommerce;
			// $order = new WC_Order(599);
			// var_dump($order->get_items());
			// die();
			// var_dump($woocommerce->cart->calculate_shipping());
			// die();

			$post = $_POST;
			if (empty($post)){
				$phpinput = file_get_contents('php://input');
				$post = json_decode($phpinput, true);
			}
			$fields = ["first_name","last_name","email","phone","country","state","address_1","city","postcode"];
			foreach($fields AS $key){
				if (empty($post['billing'][$key])){
					wp_send_json_error(['type' => "billing", 'field' => $key]);
				}
			}
			if(is_array($post['shipping'])){
				foreach($fields AS $key){
					if (empty($post['shipping'][$key])){
						wp_send_json_error(['type' => "shipping", 'field' => $key]);
					}
				}
			}

			if (is_null($post['shipping'])) {
				$post['shipping'] = $post['billing'];
			}

			$gateway = WC_Kueski_Gateway::get_instance();
			$order = wc_create_order();
			foreach($woocommerce->cart->get_cart() AS $item) {
				$order->add_product( $item['data'], $item['quantity'] );
			}

			$order->set_payment_method( $gateway->id );
			$order->set_payment_method_title( $gateway->title );
			$order->set_address( $post['billing'], 'billing' );
			$shipping = $woocommerce->cart->calculate_shipping();
			if (count($shipping) > 0) {
				$order->set_address( $post['shipping'], 'shipping' );
				foreach($woocommerce->cart->calculate_shipping() AS $rate) {
					$item = new WC_Order_Item_Shipping();
					$item->set_props(array('method_title' => $rate->label, 'method_id' => $rate->id, 'total' => wc_format_decimal($rate->cost), 'taxes' => $rate->taxes, 'meta_data' => $rate->get_meta_data()));
					$order->add_item($item);
				}
			}
			foreach($woocommerce->cart->get_applied_coupons() AS $coupon) {
				$order->apply_coupon($coupon);
			}
			$order->calculate_shipping();
			$order->calculate_taxes();
			$order->calculate_totals();
			$order->save();

			$items = [];
			$subtotal = 0;
			// $tax = 0;
			foreach($order->get_items() AS $item) {
				$items[] = [
					'name' => $item->get_name(),
					'description' => $item->get_product()->get_description(),
					'price' => (float)number_format($item->get_total() / $item->get_quantity(), 2, '.', ''),
					'tax' => (float)number_format($item->get_total_tax(), 2, '.', ''),
					'quantity' => (int)$item->get_quantity(),
					'sku' => $item->get_product()->get_sku(),
					"currency" => $order->get_currency()
				];
				$subtotal += (float)$item->get_total();
				// $tax += $item_tax;
			}
			// $shipping = (float)$woocommerce->cart->calculate_shipping()[0]->get_cost() + (float)$woocommerce->cart->calculate_shipping()[0]->get_shipping_tax();

			// var_dump($order->get_data());

			$response = [
				"description" => "Orden Nro {$order->get_id()}",
			    "order_id" => $order->get_id(),
			    "order_key" => $order->get_order_key(),
			    "callbacks" => [
			        "on_success" => html_entity_decode( $order->get_checkout_order_received_url( ) ),
			        "on_canceled" => html_entity_decode( $order->get_cancel_order_url() )
			    ],
			    "items" => $items,
			    "amount" => [
			        "total" => (float)number_format($order->get_total(), 2, '.', ''),
			        "currency" => $order->get_currency(),
			        "details" => [
			            "subtotal" => (float)number_format($subtotal, 2, '.', ''),
			            "shipping" => (float)number_format($order->get_total_shipping(), 2, '.', ''),
			            "tax" => (float)number_format($order->get_total_tax(), 2, '.', ''),
			            "handling_fee" => (float)number_format($order->get_total_fees(), 2, '.', ''),
			        ]
			    ]
			];

			// print_r($response);
			// die();
			
			wp_send_json_success($response);
		}
	);
endif;
