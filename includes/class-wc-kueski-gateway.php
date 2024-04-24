<?php
/**
 * Modulo Kueski
 *
 * @author    Lievant <info@lievant.com>
 * @copyright 2019 Lievant
 * @license   Commercial use allowed (Non-assignable & non-transferable), can modify source-code but cannot distribute modifications (derivative works).
 */

// include_once( dirname( __FILE__ ) . '/class-wc-override-payment-gateway.php' );
include_once( dirname( __FILE__ ) . '/kueskilib.php' );
/**
 * WC Kueski Gateway Class.
 *
 * Built the Kueski method.
 */
if ( ! class_exists( 'WC_Kueski_Gateway' ) ) :
	class WC_Kueski_Gateway extends WC_Payment_Gateway {

		static private $client_id       		 = null;
		static private $client_secret   		 = null;
		static private $sandbox         		 = null;
		static private $widget_product  		 = true;
		static private $widget_cart     		 = true;
		static private $is_load         		 = null;
		static private $show_debug      		 = false;
		static private $log             		 = null;
		static private $color_schema    		 = null;
		static private $color_schema_cart     	 = null;
		static private $color_schema_checkout    = null;
		static private $font_size	    		 = null;
		static private $text_aling	    		 = null;
		static private $decimals        		 = null;
		static private $cache_metadata  		 = array();

        private $setting;
        private $kueski_currencies;
        private $currency_iso;

        private $mp_completed;
        private $convertion_option;
        
		private $api_me                 = null;
		

		/**
		 * Constructor for the gateway.
		 *
		 * @return void
		 */
		public function __construct() {

			$this->id              = 'kueski-gateway';
			$this->icon            = apply_filters( 'woocommerce_kueski_icon', plugins_url( 'images/kueski.png', plugin_dir_path( __FILE__ ) ) );
			$this->has_fields      = false;
			$this->method_title    = __( 'Kueski', 'woocommerce-kueski' );

			self::check_database();

			$this->kueski_currencies    = include 'data-currencies.php';
			$this->currency_iso = 'MXN';
			$this->setting = $this->kueski_currencies[ 'KSK' ];

			// Load the settings.
			$this->init_settings();

			// Define user set variables.
			//$this->title                    = $this->get_option( 'title', __( 'Compra ahora, paga después.', 'woocommerce-kueski' ) );
			//$this->description              = $this->get_option( 'description', __( 'Serás redirigido al sitio de Kueski Pay para completar tu solicitud.', 'woocommerce-kueski' ) );
			$this->title                    = __( 'Elige cuántas quincenas, sin tarjeta de crédito.', 'woocommerce-kueski' );
			$this->description              = __( '<strong>Al pagar con kueski Pay</strong><ul style="margin-left:0;"><li style="list-style:disc !important">Compras ahora y terminas de pagar después</li><li style="list-style:disc !important">Eliges el número de quincenas</li><li style="list-style:disc !important">Puedes comprar en miles de comercios afiliados</li></ul>', 'woocommerce-kueski' );
			$this->mp_completed             = $this->get_option( 'mp_completed' ) == 'yes';
			
			if ( empty( $this->convertion_option ) ) {
				$this->convertion_option = 'off';
			}

			self::$client_id            = (string) $this->get_option( 'client_id' );
			self::$client_secret        = (string) $this->get_option( 'client_secret' );
			self::$sandbox              = $this->get_option( 'sandbox' ) == 'yes';
			self::$show_debug           = $this->get_option( 'debug' ) == 'yes';
			self::$widget_product       = true;
			self::$widget_cart          = true;
			self::$color_schema        = (string) $this->get_option( 'color_scheme' );
			self::$color_schema_cart        = (string) $this->get_option( 'color_scheme_cart' );
			self::$color_schema_checkout        = (string) $this->get_option( 'color_scheme_checkout' );
			self::$font_size        = (string) $this->get_option( 'font_size' );
			self::$text_aling        = (string) $this->get_option( 'text_align' );
			self::$decimals             = (int)$this->get_option( 'decimals', 2);
			self::$is_load              = $this;

			// Actions.
			add_action( 'valid_kueski_ipn_request', array( $this, 'successful_request' ) );
			add_action( 'woocommerce_receipt_' . $this->id, array( $this, 'receipt_page' ) );
			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			add_action( 'woocommerce_kueski_metabox', array( $this, 'woocommerce_kueski_metabox' ) );
			add_filter( 'woocommerce_thankyou_order_received_text', array( $this, 'thankyou_text' ), 10, 2 );
			add_action( 'woocommerce_order_status_refunded', array( $this, 'void_order' ) );
			add_action( 'woocommerce_order_status_cancelled', array( $this, 'void_order' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'hook_js' ) );
			add_action( 'wp_head', array( $this, 'hook_css' ) );
            add_action( 'wp_footer', array($this, 'add_product_widget_init') );

			if ( is_admin() && isset( $_GET['section'] ) && $this->id == $_GET['section'] ) {
				$dt1 = dirname( __FILE__ ) . '/.test.txt';
				$dt3 = dirname( __FILE__ ) . '/../logs/.test.txt';
				@file_put_contents( $dt1, 'testing' );
				@file_put_contents( $dt3, 'testing' );
				$t1 = @file_get_contents( $dt1 );
				$t3 = @file_get_contents( $dt3 );
				@unlink( $dt1 );
				@unlink( $dt3 );
				if ( $t1 != 'testing' ) {
					add_action( 'admin_notices', array( $this, 'directory_includes_nowrite' ) );
				}
				if ( $t3 != 'testing' ) {
					add_action( 'admin_notices', array( $this, 'directory_logs_nowrite' ) );
				}
				if ( empty( self::$client_id ) ) {
					add_action( 'admin_notices', array( $this, 'client_id_missing_message' ) );
				}
				if ( empty( self::$client_secret ) ) {
					add_action( 'admin_notices', array( $this, 'client_secret_missing_message' ) );
				}
				if ( ! empty( self::$client_secret ) && ! empty( self::$client_id ) && ! $this->get_kueski_data() ) {
					add_action( 'admin_notices', array( $this, 'client_secret_invalid_message' ) );
				}
				if ( ! $this->using_supported_currency() ) {
					add_action( 'admin_notices', array( $this, 'currency_not_supported_message' ) );
				}
				// Load the form fields.
				$this->init_form_fields();
			}// End if().
		}
		public function check_htaccess()
		{
			$path = ABSPATH.'.htaccess';
			$htaccess = @file_get_contents($path);
			if (strstr($htaccess, 'HTTP_AUTHORIZATION') === false) {
				$htaccess = str_ireplace(
					'RewriteEngine on',
					"RewriteEngine on\n\nRewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]",
					$htaccess
				);
				@unlink($path);
				@file_put_contents($path, $htaccess);
			}
		}
		public function process_admin_options()
		{
			$this->check_htaccess();
			return parent::process_admin_options();
		}
		public function get_kueski_data($force_reload = true)
		{
			if (!self::get_client_id() || !self::get_client_secret()) {
				return false;
			}
			if (!$force_reload && !is_null($this->api_me)) {
				return $this->api_me;
			}
			$api = self::get_api_instance();
			$cache_id = 'mp_me_'.md5(self::get_client_id().'-'.self::get_client_secret());
			$me = false;
			if (!$force_reload && $me = self::get_metadata(0, $cache_id)) {
				self::debug('Result cache verifyKueski: '.self::pL($me, true));
				if (isset($me['status'])) {
					if (time() - $me['time'] < 10) {
						if ($me['status'] == 'fail') {
							self::debug('If ERROR-verifyKueski: '.self::pL($me, true));
							return false;
						} else {
							$this->api_me = $me;
							return true;
						}
					}
				}
			}
			try {
				$me = $api->isApiKeyValid();
				$me['time'] = time();
				self::set_metadata(0, $cache_id, $me);
				self::debug('Result verifyKueski: '.self::pL($me, true));
				if (!$me || !isset($me['status']) || $me['status'] == 'fail') {
					self::debug('Try ERROR-verifyKueski: '.self::pL($me, true));
					return false;
				}
				self::debug('verifyKueski: new cache '.$cache_id.' -> '.self::pL($me, true));
				$this->api_me = $me;
                self::debug("pasaaa ");
				return $me;
			} catch (Exception $e) {
				self::debug('Catch ERROR-verifyKueski: '.$e->getFile()."[".$e->getLine()."] -> ".$e->getMessage());
				return false;
			}
			return false;
		}
		public static function pL(&$data, $return_log = false)
		{
			if ( ! self::$is_load ) {
				return print_r($data, $return_log);
			}
			if ( ! self::$show_debug ) {
				return '';
			}
			return print_r($data, $return_log);
		}
		static public function debug( $message ) {
			if ( ! self::$is_load ) {
				self::$is_load = new WC_Kueski_Gateway();
			}
			if ( self::$show_debug && ! empty( $message ) ) {
				$path = dirname( __FILE__ ) . '/..';
				if ( ! @is_dir( $path . '/logs' ) ) {
					@mkdir( $path . '/logs' );
				}

				if ( ! @is_dir( $path . '/logs/' . date( 'Y-m' ) ) ) {
					@mkdir( $path . '/logs/' . date( 'Y-m' ) );
				}

				$fp = @fopen( $path . '/logs/' . date( 'Y-m' ) . '/log-' . date( 'Y-m-d' ) . '.log', 'a' );

				@fwrite( $fp, "\n----- " . date( 'Y-m-d H:i:s' ) . " -----\n" );
				@fwrite( $fp, $message );
				@fclose( $fp );
			}
		}
		static function get_instance() {
			if ( is_null( self::$is_load ) ) {
				self::$is_load = new WC_Kueski_Gateway();
			}
			return self::$is_load;
		}
		/**
		 * Returns a bool that indicates if currency is amongst the supported ones.
		 *
		 * @return bool
		 */
		protected function using_supported_currency() {
			if ( ! $this->setting ) {
				return false;
			}
			return get_woocommerce_currency() == $this->setting['CURRENCY'];
		}

		public function process_installment_product() {
			global $product;
			if ( empty ( self::$client_id ) || ! self::$widget_product ) {
				return;
			}
			$price = 0;
			if ( function_exists( 'wc_get_price_to_display' ) ) {
				$price = wc_get_price_to_display( $product );
			} else {
				$display_price         = $product->get_display_price();
				$display_regular_price = $product->get_display_price( $product->get_regular_price() );
				if ( $display_regular_price > 0 ) {
					$price = $display_regular_price;
				} else {
					$price = $display_price;
				}
			}
			if ( (float) $price < 0.01 ) {
				return;
			}
			echo $this->showCalculatorInstallment( $price, 'product', $product->get_title() );
		}
		public function widget_cart() {
			if ( empty ( self::$client_id ) || ! self::$widget_cart ) {
				return;
			}
			echo $this->showCalculatorInstallment( WC()->cart->total );
		}
		public function widget_checkout() {
			if ( empty ( self::$client_id ) || ! self::$widget_cart ) {
				return;
			}
			echo $this->showCalculatorInstallment( WC()->cart->total, 'checkout', '' );
		}
		/**
		* Show installment calculator on Product Sheet
		*
		* @return void
		*/
		private function showCalculatorInstallment( $price, $type = 'cart', $name = false) {
			$price = (int)($price  * 100.0);
			$cdn = self::$sandbox?'sandbox-':'';
			$sandbox = self::$sandbox?'&sandbox=true':'';
			if ($type == 'product'){
				$color_schema = self::$color_schema;
			} else if ($type == 'cart') {
				$color_schema = self::$color_schema_cart;
			} else if ($type == 'checkout'){
				$color_schema = self::$color_schema_checkout;
			}
			$font_size = self::$font_size;
			$text_aling = self::$text_aling;
			ob_start();
			?>
				<div class="row">
					<div class="col-md-12" class="woo-kueskipay-widget">
						<kueskipay-widget
							data-kpay-widget-amount="<?php echo $price; ?>"
							data-kpay-widget-type="<?php echo $type; ?>"
							data-kpay-color-scheme="<?php echo $color_schema; ?>"
							data-kpay-widget-font-size="<?php echo $font_size; ?>"
							data-kpay-widget-text-align="<?php echo $text_aling; ?>"
							<?php 
							if ($type == 'product') {
							echo "data-kpay-widget-product-name=\"{$name}\"";
							}
							?>
						></kueskipay-widget>
						<script id="kpay-advertising-script"
						src="https://<?php echo $cdn; ?>cdn.kueskipay.com/widgets.js?authorization=<?php echo self::$client_id.$sandbox; ?>&integration=woocommerce&version=v<?php echo WC_Kueski::VERSION; ?>">
						</script>
					</div>
				</div>
			<?php
			$out = ob_get_contents();
			ob_end_clean();
			return $out;
		}
		/**
		 * Determina si kueski esta disponible
		 *
		 * @return bool
		 */
		public function is_available() {
			$available = false;

            if(WC()->cart){
                self::debug("entra cart ");
            }else{
                self::debug("no cart ");
            }
            
			if ( WC()->cart && $this->get_kueski_data() ) {
				$ordertotal = (float)wp_kses_data( WC()->cart->total );
				// Test if is valid for use.
				$available = ( 'yes' == $this->settings['enabled'] ) &&
						! empty( self::$client_id ) &&
						! empty( self::$client_secret ) &&
						$this->using_supported_currency() &&
						$ordertotal >= (float)$this->api_me['data']['merchant_limits']['min_amount'] && 
						$ordertotal <= (float)$this->api_me['data']['merchant_limits']['max_amount'];
				}
			return $available;
		} 

		/**
		 * Initialise Gateway Settings Form Fields.
		 *
		 * @return void
		 */
		public function init_form_fields() {
			if ( ! $this->setting ) {
				return;
			}
			$this->form_fields = include 'data-settings-kueski.php';
		}
		/**
		 * Check response.
		 *
		 * @param  object $order Order data.
		 *
		 * @return bool.
		 */
		public function check_response ( $order, $show_echo = true) {
			$paying = false;
			$order_id = method_exists( $order, 'get_id' )?$order->get_id():$order->id;
			return true;
		}
		/**
		 * Void order on Kueski
		 *
		 * @param int $order_id Order ID..
		 *
		 * @return void
		 *
		 * @since 1.0.0
		 */
		public function void_order( $order_id ) {
			//No existe en Kueski
		}
		private function getBillingAddress($order) {
			$address_kueski = new stdClass;
			$address_kueski->name = new stdClass;
			$address_kueski->address = new stdClass;
			$address_kueski->name->name = $order->get_billing_first_name();
			$address_kueski->name->last = $order->get_billing_last_name();
			$address_kueski->address->city = $order->get_billing_city();
			$address_kueski->address->address = $order->get_billing_address_1();
			$address_kueski->address->interior = $order->get_billing_address_2();
			$address_kueski->address->state = $order->get_billing_state();
			$address_kueski->address->zipcode = $order->get_billing_postcode();
			$address_kueski->address->country = $order->get_billing_country();
			$address_kueski->phone_number = $order->get_billing_phone();
			$address_kueski->email = $order->get_billing_email();
            $valid_address = self::validate_object_properties($address_kueski);

            if (!$valid_address) {
                return false;
            }
            
			return $address_kueski;
		}
		private function getShippingAddress($order) {
			$address_kueski = new stdClass;
			$address_kueski->name = new stdClass;
			$address_kueski->address = new stdClass;
			$address_kueski->name->name = $order->get_shipping_first_name();
			$address_kueski->name->last = $order->get_shipping_last_name();
			$address_kueski->address->city = $order->get_shipping_city();
			$address_kueski->address->address = $order->get_shipping_address_1();
			$address_kueski->address->interior = $order->get_shipping_address_2();
			$address_kueski->address->state = $order->get_shipping_state();
			$address_kueski->address->zipcode = $order->get_shipping_postcode();
			$address_kueski->address->country = $order->get_shipping_country();
			$address_kueski->phone_number = $order->get_billing_phone();
			$address_kueski->email = $order->get_billing_email();
			$address_kueski->type = 'HOME';
            $valid_address = self::validate_object_properties($address_kueski);

            if (!$valid_address) {
                return false;
            }

			return $address_kueski;
		}

        static private function validate_object_properties($address) {
            $is_valid = true;

            foreach ($address as $key => $value) {
                if (is_object($value)) {
                    if (!self::validate_object_properties($value)) {
                        $is_valid = false;
                        break;
                    }
                } else {
                    if (!self::validate_property($address, $key)) {
                        $is_valid = false;
                        break;
                    }
                }
            }

            return $is_valid;
        }

        static private function validate_property($object, $key){
            $value = $object->$key;

            if (is_null($value) || $value == ''){
                return false;
            }else {
                return true;
            }

        }
		static private function wp_is_mobile() {
			if ( function_exists('wp_is_mobile') ) {
				return wp_is_mobile();
			}
			if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
				$is_mobile = false;
			} elseif ( strpos( $_SERVER['HTTP_USER_AGENT'], 'Mobile' ) !== false // many mobile devices (all iPhone, iPad, etc.)
				|| strpos( $_SERVER['HTTP_USER_AGENT'], 'Android' ) !== false
				|| strpos( $_SERVER['HTTP_USER_AGENT'], 'Silk/' ) !== false
				|| strpos( $_SERVER['HTTP_USER_AGENT'], 'Kindle' ) !== false
				|| strpos( $_SERVER['HTTP_USER_AGENT'], 'BlackBerry' ) !== false
				|| strpos( $_SERVER['HTTP_USER_AGENT'], 'Opera Mini' ) !== false
				|| strpos( $_SERVER['HTTP_USER_AGENT'], 'Opera Mobi' ) !== false ) {
					$is_mobile = true;
			} else {
				$is_mobile = false;
			}
			/**
			 * Filters whether the request should be treated as coming from a mobile device or not.
			 *
			 * @since 4.9.0
			 *
			 * @param bool $is_mobile Whether the request is from a mobile device or not.
			 */
			return apply_filters( 'wp_is_mobile', $is_mobile );
		}

		/**
		 * Get rounded total of a given order.
		 *
		 * @param int $order Order ID or order object.
		 *
		 * @return float
		 *
		 * @since 1.0.0
		 */
		protected function _get_rounded_total_in_order( $order, $ototal ) {
			$decimals = self::$decimals;
			$total = 0;
			$total_tax = 0;
			foreach ( $order->get_items() as $cart_item_key => $values ) {
				$amount     =  round( $values['line_subtotal'] / $values['qty'] , $decimals );
				$total      += round( $amount * $values['qty'], $decimals );
				$total_tax  += round( $values['line_subtotal_tax'], $decimals );
			}
			$discount_total = ($total + $total_tax) - $ototal;
			$dtotal = $discount_total * (1.0 - $total_tax / $total);
			$dtax = $discount_total * ($total_tax / $total);
			$rounded_total = 0;
			$rounded_total_tax = 0;
			foreach ( $order->get_items() as $cart_item_key => $values ) {
				$d  = $dtotal * ( $values['line_subtotal'] / $total );
				$amount             =  $values['line_subtotal'];
				$amount             -= $d;
				$amount             =  round( $amount / $values['qty'] , $decimals );
				$rounded_total      += round( $amount * $values['qty'], $decimals );
				
				$d = $total_tax > 0?($dtax * ( $values['line_subtotal_tax'] / $total_tax )):0.0;
				$amount             = $values['line_subtotal_tax'];
				$amount             -= $d;
				$rounded_total_tax  += round( $amount, $decimals );
			}
			return array('total' => $rounded_total, 'tax' => $rounded_total_tax);
		}
	
		/**
		 * Get line items from given order.
		 *
		 * @param int $order Order ID or order object.
		 *
		 * @return array Line items
		 *
		 * @since 1.0.0
		 */
		protected function _get_line_items_from_order( $order, $ototal ) {
			$decimals = self::$decimals;
			$items = array();
			$currency = get_woocommerce_currency();
			$decimals = self::$decimals;
			$total = 0;
			$total_tax = 0;
			foreach ( $order->get_items() as $cart_item_key => $values ) {
				$amount     =  round( $values['line_subtotal'] / $values['qty'] , $decimals );
				$total      += round( $amount * $values['qty'], $decimals );
				$total_tax  += round( $values['line_subtotal_tax'], $decimals );
			}
			$discount_total = ($total + $total_tax) - $ototal;
			$dtotal = $discount_total * (1.0 - $total_tax / $total);
			$dtax = $discount_total * ($total_tax / $total);
			$rounded_total = 0;
			$rounded_total_tax = 0;
			foreach ( $order->get_items() as $cart_item_key => $values ) {
				$d  = $dtotal * ( $values['line_subtotal'] / $total );
				$amount             =  $values['line_subtotal'];
				$amount             -= $d;
				$rounded_total      =  round( $amount / $values['qty'] , $decimals );
				
				$d = $total_tax > 0?($dtax * ( $values['line_subtotal_tax'] / $total_tax )):0.0;
				$amount             = $values['line_subtotal_tax'];
				$amount             -= $d;
				$rounded_total_tax  = round( $amount, $decimals );
				
				if ((int)$values['variation_id'] > 0) {
					$product = new WC_Product_Variation($values['variation_id']);
					$description = trim(strip_tags($product->get_short_description()));
					if (empty($description)) {
						$product2 = new WC_Product($values['product_id']);
						$description = trim(strip_tags($product2->get_short_description()));
					}
				} else {
					$product = new WC_Product($values['product_id']);
					$description = trim(strip_tags($product->get_short_description()));
				}
				$item = new stdClass;
				$item->name = $values['name'];
				$item->description = !$description || empty($description)?$values['name']:$description;
				$item->description = str_replace(
					array('á', 'Á', 'é', 'É', 'í', 'Í', 'ó', 'Ó', 'ú', 'Ú', 'ñ', 'Ñ'),
					array('a', 'A', 'e', 'E', 'i', 'I', 'o', 'O', 'u', 'U', 'n', 'N'),
					$item->description
				);
				$item->description = iconv("UTF-8", "ISO-8859-5//IGNORE", $item->description);
				if (strlen($item->description) > 128) {
					$item->description = substr($item->description, 0, 124).'...';
				}
				$item->currency = $currency;
				$item->sku = $product->get_sku();
				$item->quantity = (int)$values['qty'];
				$item->tax = $rounded_total_tax;
				$item->price = $rounded_total;

				$items[] = $item;
			}

			return $items;
		}

		/**
		 * Get details from given order_id.
		 *
		 * This is the details when buyer is checking out from checkout page.
		 *
		 * @param int $order_id Order ID.
		 *
		 * @return array Order details
		 *
		 * @since 1.0.0
		 */
		protected function _get_details_from_order( $order ) {
			$decimals      = self::$decimals;
			$total = $order->get_total() - $order->get_shipping_total();
			$rounded_total = $this->_get_rounded_total_in_order( $order, $total );
	
			$details = array(
				//'order_tax'         => round( $order->get_total_tax(), $decimals ),
				'order_tax'         => round( $rounded_total['tax'], $decimals ),
				'shipping'          => round( $order->get_shipping_total(), $decimals ),
				'discounts'         => 0,
				//'total_item_amount' => round( $order->get_subtotal(), $decimals ),
				'total_item_amount' => round( $rounded_total['total'], $decimals ),
				'items'             => $this->_get_line_items_from_order( $order, $total ),
			);
			$details['order_total'] = round( $details['total_item_amount'] + $details['order_tax'] + $details['shipping'] - $details['discounts'], $decimals );
	
			self::debug("details result i: ".self::pL($details, true));
			// Compare WC totals with what Kueski will calculate to see if they match.
			// if they do not match, check to see what the merchant would like to do.
			// Options are to remove line items or add a line item to adjust for
			// If the totals don't line up, adjust the tax to make it work (it's
			// probably a tax mismatch).
			$wc_order_total = round( $order->get_total(), $decimals );
			if ( (float) $wc_order_total !== (float) $details['order_total'] ) {
				$details['discounts'] += round( $details['order_total'], $decimals ) - $wc_order_total;
				$details['discounts'] = round( $details['discounts'], $decimals );
				$details['order_total'] = $wc_order_total;
			}
			self::debug("details result t: ".self::pL($details, true));
			return $details;
		}
		/**
		 * Generate the form.
		 *
		 * @param int $order_id Order ID.
		 *
		 * @return string           Payment form.
		 */
		public function generate_form( $order_id ) {
			$order = new WC_Order( $order_id );
			if ( ! $this->check_response ( $order ) ) {
				return '';
			}
			if ( ! $this->get_kueski_data( ) ) {
				return '';
			}
			$order_id = method_exists( $order, 'get_id' )?$order->get_id():$order->id;
			$currency = get_woocommerce_currency();
			
			$payment = self::get_metadata(
				$order_id,
				'payment_data'
			);
			if (!$payment) {
				$total = $order->get_total();
				if ($total >= (float)$this->api_me['data']['merchant_limits']['min_amount'] && 
							$total <= (float)$this->api_me['data']['merchant_limits']['max_amount']) {
					$url = html_entity_decode( $order->get_checkout_order_received_url( ) );
					if (strpos($url, '?') > 0) {
						$url .= '&return_kueski='.md5($order_id.$total.self::get_client_secret());
					} else {
						$url .= '?return_kueski='.md5($order_id.$total.self::get_client_secret());
					}
					$shipping = $order->get_shipping_total();
					$tax = 0.0;
					$taxes = $order->get_tax_totals();
					foreach ( $taxes as $t ) {
						$tax += $t->amount;
					}
					$details = $this->_get_details_from_order( $order );
                    
					$data = array(
						'description' => 'Orden Nro '.$order_id,
						'order_id' => $order_id,
						'callbacks' => array(
							'on_success' => $url,
							'on_reject' => html_entity_decode( $order->get_cancel_order_url() ),
							'on_canceled' => html_entity_decode( $order->get_cancel_order_url() ),
							'on_failed' => html_entity_decode( $order->get_cancel_order_url() )
						),
						"items" => $details['items'],
						"amount" => array(
							'total' => (float)$details['order_total'],
							"currency" => $currency,
							"details" => array(
								'subtotal' => (float)$details['total_item_amount'],
								'shipping' => (float)$details['shipping'],
								'tax' => (float)$details['order_tax'],
								"handling_fee" => (float)$details['discounts'] * -1.0,
							)
						),
					);

                    $billing_address = $this->getBillingAddress( $order );
                    if ($billing_address) {
                        $data['billing'] = $billing_address;
                    }

                    $shipping_address = $this->getShippingAddress( $order );
                    if ($shipping_address) {
                        $data['shipping'] = $shipping_address;
                    }

					self::debug("createOrder: ".json_encode($data));
					$api = self::get_api_instance();
					try {
						$payment = $api->createOrder($data);
						$this->check_htaccess();
						self::debug("createOrder result: ".self::pL($payment, true));
					} catch (Exception $e) {
						self::debug("createOrder $order_id data: ".self::pL($data, true));
						self::debug("createOrder $order_id Exception: ".$e->getFile().'['.$e->getLine().']: '.$e->getMessage());
						$payment = false;
					}
				}
			}
			if ( $payment ) {
				self::debug("createOrder $order_id result: ".self::pL($payment['data']->payment_id, true));
				self::set_metadata(
					$order_id,
					'payment_id',
					$payment['data']->payment_id
				);
				self::set_metadata(
					$order_id,
					'payment_url',
					$payment['url']
				);
				self::set_metadata(
					$order_id,
					'payment_data',
					$payment
				);
                $order->update_status('pending', __( 'Kueski: Waiting for payment.', 'woocommerce-kueski' ));

                wp_redirect($payment['url']);
				return;
			} else {
				$html = '<p>' . __( 'There was a problem communicating with Kueski. Try again later...', 'woocommerce-kueski' ) . '</p>';
			}
			$html .= ' <a id="cancel_payment_kueski" class="button cancel" href="' . esc_url( $order->get_cancel_order_url() ) . '">' . __( 'Cancel &amp; Restore Cart', 'woocommerce-kueski' ) . '</a>';
			return $html;
		}
		public function checkIpn($input) {
			if (isset($input['order_id'])) {
				$headers = kueskiGetAllHeaders();
				WC_Kueski_Gateway::debug("checkIpn: POST: ".var_export($input, true).' - Header:'.var_export($headers, true));
				$api = self::get_api_instance();
				if (!isset($headers['Authorization']) || empty($headers['Authorization'])) {
					if (!isset($headers['Kueski-Authorization']) || empty($headers['Kueski-Authorization'])) {
						WC_Kueski_Gateway::debug("Result: 'reject' Authorization is empty");
						$api->confirmWebhook(array(
							'status' => 'reject',
							'error' => 'Authorization and Kueski-Authorization is empty',
							'headers' => $headers
						));
						exit;
					} else {
						$headers['Authorization'] = $headers['Kueski-Authorization'];
					}
				}
				$jwt_token = explode(' ', $headers['Authorization'])[1];
				if ($jwt_token === $api->getApiSecret()) {
					$input['public_key'] = $api->getApiKey();
					$input['iat'] = time();
					$input['jti'] = hash('sha256', $api->getApiSecret().':'.$input['iat']);
					$decode['data'] = $input;
				} else {
					$decode = $api->decodeJWT($jwt_token);
				}
				if (!$decode) {
					WC_Kueski_Gateway::debug("Result: 'reject' Invalid Token");
					$api->confirmWebhook(array(
						'status' => 'reject',
						'error' => 'Invalid Token'
					), $jwt_token);
					exit;
				}
				if ($decode['error']) {
					WC_Kueski_Gateway::debug("Result: 'reject' Invalid Token: ".$decode['error_str']);
					$api->confirmWebhook(array(
						'status' => 'reject',
						'error' => $decode['error_str']
					), $jwt_token);
					exit;
				}
				WC_Kueski_Gateway::debug("Result: Validating: ".var_export($decode, true));
				$data = $decode['data'];
				if (!isset($data['order_id']) || empty($data['order_id']) || hash('sha256', $api->getApiSecret().':'.$data['iat']) != $data['jti']) {
					WC_Kueski_Gateway::debug("Result: 'reject' Invalid Hash");
					$api->confirmWebhook(array(
						'status' => 'reject',
						'error' => 'Invalid Hash Token'
					), $jwt_token);
					exit;
				}
				
				$order = new WC_Order( $data['order_id'] );
				if (abs($order->get_total() - $data['amount']) > 1.0) {
					$order->update_status( 'failed', __( 'Kueski: Amount is invalid.', 'woocommerce-kueski' ) . " -> " . $order->get_total().' diff of '.$input['amount'] );
					self::debug("Result: 'reject' 1 > ".$order->get_total().' - '.$data['amount']);
					$api->confirmWebhook(array('status' => 'reject', 'error' => 'Incorrect Amount'), $jwt_token);
				}
				if ($data['status'] == 'approved') {
					$order->add_order_note( __( 'Kueski: Payment approved.', 'woocommerce-kueski' ) );
					$order->payment_complete();
					if ( $this->mp_completed ) {
						$order->update_status( 'completed', __( 'Kueski: Order processed.', 'woocommerce-kueski' ) );
					}
					self::debug("Result: 'accept'");
					$api->confirmWebhook(array('status' => 'accept', 'error' => ''), $jwt_token);
				}

				$order->update_status( 'failed', __( 'Kueski: Transaction was declined.', 'woocommerce-kueski' ) );

				if (in_array($data['status'], array('canceled', 'denied', 'reject'))) {
					$api->confirmWebhook(array('status' => 'ok'), $jwt_token);
				} else {
					$api->confirmWebhook(array('status' => 'reject', 'error' => 'Incorrect status '.$input['status']), $jwt_token);
				}
			}
		}
		/**
		 * Define the woocommerce_thankyou_order_received_text callback.
		 *
		 * @param html  $var Default value.
		 * @param order $order WC_Order.
		 *
		 * @return html
		 *
		 * @since 1.0.0
		 */
		function thankyou_text( $var, $order ) {
			$old_wc    = version_compare( WC_VERSION, '3.0', '<' );
			$order_id  = $old_wc ? $order->id : $order->get_id();
			echo '<script>
					if (typeof window.opener != "undefined" && typeof window.opener.location != "undefined") {
						window.opener.location.href = window.location.href;
						setTimeout(function(){window.close();}, 200);
					}
				  </script>';
			$total = $order->get_total();
			if (isset($_GET['return_kueski']) && $_GET['return_kueski'] == md5($order_id.$total.self::get_client_secret())) {
				$transaction_id = $this->get_metadata( $order_id, 'payment_id' );
				if ($transaction_id) {
					return '<center>' . __( 'Thank you. Your order has been received.', 'woocommerce-kueski' ) . '<br /><b>' . __( 'You Transaction ID is', 'woocommerce-kueski' ) . '</b>: ' . $transaction_id . '</center>';
				}   
			}

			return $var;
		}
		/**
		 * Fix Kueski CSS.
		 *
		 * @return string Styles.
		 */
		public function hook_css() {
			wp_register_style( 'kueski_style', plugins_url( 'woocommerce-kueski/kueski_style.css' , basename( __FILE__ ) ) );
			wp_enqueue_style( 'kueski_style' );
		}
		/**
		 * Load JS for Kueski.
		 *
		 * @return void.
		 */
		public function hook_js() {
			wp_enqueue_script( 'wc-kueskijs', plugins_url( 'woocommerce-kueski/kueski_script.js' , basename( __FILE__ ) ), array( 'jquery' ), WC_Kueski::VERSION, true );
			wp_localize_script( 'wc-kueskijs', 'wc_kueski_context',
				array(
					'home_url'  => home_url(),
					'public_key' => self::$client_id,
					//'endpoint' => self::$sandbox?self::$api_client_sandbox_url:self::$api_client_url,
					'messages' => array(
						'server_loading'    => __( 'Loading...', 'woocommerce-kueski' ),
					)
				)
			);
		}
		/**
		 * Process the payment and return the result.
		 *
		 * @param int $order_id Order ID.
		 *
		 * @return array           Redirect.
		 */
		public function process_payment( $order_id ) {
			$order = new WC_Order( $order_id );
			return array(
				'result'   => 'success',
				'redirect' => $order->get_checkout_payment_url( true ),
			);
		}

		/**
		 * Output for the order received page.
		 *
		 * @return void
		 */
		public function receipt_page( $order_id ) {
			echo $this->generate_form( $order_id );
		}

		static private function get_client_id() {
			if ( ! self::$is_load ) {
				self::$is_load = new WC_Kueski_Gateway();
			}
			return self::$client_id;
		}

		static private function get_client_secret() {
			if ( ! self::$is_load ) {
				self::$is_load = new WC_Kueski_Gateway();
			}
			return self::$client_secret;
		}

		static public function set_metadata( $order_id, $key, $value ) {
			global $wpdb;
			self::$cache_metadata[$order_id.'-'.$key] = $value;
			$table_name = $wpdb->prefix . 'woo_kueski';
			$exists = $wpdb->get_var($wpdb->prepare(
				"SELECT `id` FROM
					$table_name
				WHERE
						`order_id` = %d
					AND
						`key` = '%s'
				LIMIT 1",
				(int) $order_id,
				$key
			));
			if ( $exists ) {
				$result = $wpdb->update( $table_name,
					array(
						'data' => serialize( $value ),
					),
					array(
						'order_id' => $order_id,
						'key' => $key,
					),
					array( '%s' ),
				array( '%d', '%s' ) );
			} else {
				$result = $wpdb->insert( $table_name,
					array(
					'order_id' => $order_id,
					'key' => $key,
					'data' => serialize( $value ),
				), array( '%d', '%s', '%s' ) );
			}
			self::debug( "set_metadata [order:$order_id]: [$key]=>" . self::pL( $value, true ) . ' Result: ' . self::pL( $result, true ) );
			return $result;
		}
		static public function get_metadata( $order_id, $key ) {
			global $wpdb;
			if ( isset(self::$cache_metadata[$order_id.'-'.$key] ) ) {
				return self::$cache_metadata[$order_id.'-'.$key];
			}
			$table_name = $wpdb->prefix . 'woo_kueski';
			$data = $wpdb->get_var($wpdb->prepare(
				"SELECT `data` FROM
					$table_name
				WHERE
						`order_id` = %d
					AND
						`key` = '%s'
				LIMIT 1",
				(int) $order_id,
				$key
			));
			self::debug( "get_metadata [order:$order_id]: [$key] | Result: " . self::pL( $data, true ) );
			self::$cache_metadata[$order_id.'-'.$key] = $data?unserialize( $data ):false;
			return self::$cache_metadata[$order_id.'-'.$key];
		}
		static public function check_database() {
			global $wpdb;
			$table_name = $wpdb->prefix . 'woo_kueski';
			if ( $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) != $table_name ) {
				$charset_collate = $wpdb->get_charset_collate();
				$sql = "CREATE TABLE $table_name (
					`id` int(11) NOT NULL AUTO_INCREMENT,
					`order_id` bigint NOT NULL,
					`key` varchar(255) NOT NULL,
					`data` longtext NOT NULL,
					PRIMARY KEY  (`id`),
					INDEX (`order_id`),
					INDEX (`key`)
				) $charset_collate;";

				require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
				dbDelta( $sql );
			}
		}
		static public function stdclass_to_array( $object ) {
			if ( is_object( $object ) ) {
				$object = get_object_vars( $object );
			}
			if( is_array( $object ) ) {
				return array_map( array( 'WC_Kueski_Gateway', 'stdclass_to_array' ), $object ); // recursive
			} else {
				return $object;
			}
		}

		function woocommerce_kueski_metabox() {
			global $theorder;
			$order_id = method_exists( $theorder, 'get_id' )?$theorder->get_id():$theorder->id;
			$this->check_response ( $theorder, false );
			$status = self::get_metadata( $order_id, 'payment_id' );
			if ( ! $status || empty( $status ) ) {
				echo __( 'This order was not processed by Kueski.', 'woocommerce-kueski' );
				return;
			}
			
			?>
			<table width="70%" style="width:70%">
			<?php
			echo self::showLabelMetabox( $order_id, 'payment_id', __( 'Kueski Transaction ID', 'woocommerce-kueski' ) );
			?>
			</table>
		<?php
		}
		public static function showLabelMetabox( $order_id, $id, $text, $is_price = false ) {
			$data = self::get_metadata( $order_id, $id );
			if ( false === $data || empty( $data ) ) {
				return;
			}
			?>
			<tr>
				<td><strong><?php echo $text; ?>:</strong></td><td><?php echo $is_price?wc_price( $data ):$data; ?></td>
			</tr>
			<?php
		}
		/**
			* Gets the admin url.
			*
			* @return string
			*/
		protected function admin_url() {
			if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '2.1', '>=' ) ) {
				return admin_url( 'admin.php?page=wc-settings&tab=checkout&section=WC_Kueski_Gateway' );
			}

			return admin_url( 'admin.php?page=woocommerce_settings&tab=payment_gateways&section=WC_Kueski_Gateway' );
		}

		/**
			* Error de client_id vacio
			*
			* @return string Error.
			*/
		public function client_id_missing_message() {
			echo '<div class="error"><p><strong>' . __( 'Kueski', 'woocommerce-kueski' ) . '</strong>: ' . sprintf( __( 'Please input a valid Public Key. %s', 'woocommerce-kueski' ), '<a href="' . $this->admin_url() . '">' . __( 'Click aqui para configurarlo!', 'woocommerce-kueski' ) . '</a>' ) . '</p></div>';
		}


		/**
			* Error de client_secret vacio
			*
			* @return string Error.
			*/
		public function client_secret_missing_message() {
			echo '<div class="error"><p><strong>' . __( 'Kueski', 'woocommerce-kueski' ) . '</strong>: ' . sprintf( __( 'Please input a Private Key. %s', 'woocommerce-kueski' ), '<a href="' . $this->admin_url() . '">' . __( 'Click aqui para configurarlo!', 'woocommerce-kueski' ) . '</a>' ) . '</p></div>';
		}

		/**
			* Error cuando client_id o client_secret son invalidos.
			*
			* @return string Error.
			*/
		public function client_secret_invalid_message() {
			echo '<div class="error"><p><strong>' . __( 'Kueski Desactivado', 'woocommerce-kueski' ) . '</strong>: ' . sprintf( __( 'El Public Key o Secret Key son invalidos. %s', 'woocommerce-kueski' ), '<a href="' . $this->admin_url() . '">' . __( 'Click aqui para configurarlo!', 'woocommerce-kueski' ) . '</a>' ) . '</p></div>';
		}
		/**
			* Error cuando algun directorio no es escribible.
			*
			* @return string Error.
			*/
		public function directory_nowrite( $name ) {
			echo sprintf( '<div class="error"><p><strong>' . __( 'El directorio <code>/wp-content/plugins/woocommerce-kueski/%s</code> del modulo Kueski no es escribible, cambielo a chmod 777.', 'woocommerce-kueski' ) . '</strong></p></div>', $name );
		}
		public function directory_logs_nowrite() {
			return $this->directory_nowrite( 'logs' );
		}
		public function directory_includes_nowrite() {
			return $this->directory_nowrite( 'includes' );
		}

        public function add_product_widget_init(){
            ?>
            <script type="">
                addEventListener("DOMContentLoaded", function(){
                    setTimeout(function() {
                        if (typeof KueskipayAdvertising === 'function') {
                            new KueskipayAdvertising().init();
                        }
                    }, 1000)
                });
            </script>
            <?php
        }

		/**
			* Error de moneda no soportada
			*
			* @return string
			*/
		public function currency_not_supported_message() {
			echo '<div class="error"><p><strong>' . __( 'Kueski', 'woocommerce-kueski' ) . '</strong>: ' . sprintf( __( 'Unsupported currency <code>%s</code>. Please activate a conversion rate in the module configuration or use one of the following currencies: USD, EUR.', 'woocommerce-kueski' ), get_woocommerce_currency() ) . '</p></div>';
		}

        public function get_api_instance(){

            return new KueskiLib(
                self::get_client_id(),
                self::get_client_secret(),
                'kueski_woocommerce',
                'v'.WC_Kueski::VERSION,
                'checkout_button',
                self::wp_is_mobile() ? "mobile" : "web",
                (bool)self::$sandbox
            );
            
        }

        public function generate_html_html( $key, $data ) {
			$field_key = $this->get_field_key( $key );
			$defaults  = array(
			'title'             => '',
			'type'              => 'html',
			'description'       => '',
			);

			$data = wp_parse_args( $data, $defaults );

			ob_start();
			?>
			<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $field_key ); ?>"><?php echo wp_kses_post( $data['title'] ); ?></label>
			</th>
			<td class="forminp">
				<?php echo $data['description']; ?>
			</td>
		</tr>
		<?php

		return ob_get_clean();
		}
	}
endif;
