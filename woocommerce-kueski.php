<?php
/**
 * Plugin Name: KueskiPay Gateway 
 * Plugin URI: https://www.kueskipay.com/
 * Description: Kueski plugin for WooCommerce
 * Author: Kueski
 * Author URI: https://www.kueski.com/
 * Version: 2.0.0
 * License: Commercial use allowed (Non-assignable & non-transferable), can modify source-code but cannot distribute modifications (derivative works).
 * Text Domain: woocommerce-kueski
 * Domain Path: /languages/
 * Requires at least: 6.1
 * Tested up to: 6.4.3
 * Requires PHP: 7.4
 * WC requires at least: 3.9
 * WC tested up to: 8.7.0
 */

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
		const VERSION = '2.0.0';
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
            add_action( 'init', array( $this, 'load_monitoring_endpoint' ) );
            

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
			//load_textdomain( 'woocommerce-kueski', trailingslashit( WP_LANG_DIR ) . 'woocommerce-kueski/woocommerce-kueski-' . $locale . '.mo' );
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
			if ( version_compare( self::woocommerce_instance()->version, '2.3.0', '>=' ) ) {
				$methods[] = WC_Kueski_Gateway::get_instance();
			} else {
				$methods[] = 'WC_Kueski_Gateway';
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

        /**
		 * Load monitoring endpoint logic.
		 *
		 * @return void
		 */
        public function load_monitoring_endpoint(){
            require_once plugin_dir_path( __FILE__ ) . 'includes/monitoring-endpoint.php';
        }
	}
	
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
	function kueski_process_product() {
		$instance = WC_Kueski_Gateway::get_instance();
		$instance->process_installment_product();
	}
	add_action( 'woocommerce_before_add_to_cart_form', 'kueski_process_product');
	function kueski_widget_cart() {
		$instance = WC_Kueski_Gateway::get_instance();
		$instance->widget_cart();
	}
	function kueski_widget_checkout() {
		$instance = WC_Kueski_Gateway::get_instance();
		$instance->widget_checkout();
	}
	add_action( 'woocommerce_review_order_before_payment', 'kueski_widget_checkout');
	add_action( 'woocommerce_proceed_to_checkout', 'kueski_widget_cart');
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
	function kueski_lv_check_ipn() {
		WC_Kueski::get_instance();
		$instance = WC_Kueski_Gateway::get_instance();
		$phpinput = file_get_contents("php://input");
		$headers = kueskiGetAllHeaders();
		if ($phpinput && !empty($phpinput) && (isset($_GET['ipn-kueski']) || "Bearer {$instance->settings['client_secret']}" === $headers['Authorization'])) {
			WC_Kueski_Gateway::debug("Redirect\n\n".print_r($headers, true)."\n\nGET: ".print_r($_GET, true)."\n\nPOST:".print_r($_POST, true)."\n\nPHPINPUT:".$phpinput);
			$input = json_decode($phpinput, true);
			if (isset($input['order_id'])) {
				$instance->checkIpn($input);
			}
		}
	}
	add_action( 'woocommerce_init', 'kueski_lv_load_all' );
	add_action( 'template_redirect', 'kueski_lv_check_ipn' );

	add_filter( 'cron_schedules', function ( $schedules ) {
			$schedules['every_kueski_time'] = array(
				'interval' => 129600,
				'display'  => __( 'Every 36h' ),
			);
			return $schedules;
		}
	);

endif;
