<?php
/**
 * Modulo Kueski
 *
 * @author    Lievant <info@lievant.com>
 * @copyright 2019 Lievant
 * @license   Commercial use allowed (Non-assignable & non-transferable), can modify source-code but cannot distribute modifications (derivative works).
 */

include_once( dirname( __FILE__ ) . '/kueskilib.php' );
/**
 * WC Kueski Gateway Class.
 *
 * Built the Kueski method.
 */
if ( ! class_exists( 'WC_Kueski_Gateway' ) ) :
	class WC_Kueski_Gateway extends WC_Payment_Gateway {

		static private $client_id       		 = null;
		static private $sandbox         		 = null;
		static private $widget_product  		 = false;
		static private $widget_cart     		 = false;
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
		private $api_me                 		 = null;
		static private $connected       		 = false;

		/**
		 * Constructor for the gateway.
		 *
		 * @return void
		 */
		public function __construct()
		{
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
			$this->title                    = __( 'Compra ahora, paga después.', 'woocommerce-kueski' );
			$this->description              = __( 'Serás redirigido al sitio de Kueski Pay para completar tu solicitud.', 'woocommerce-kueski' );
			$this->mp_completed             = $this->get_option( 'mp_completed' ) == 'yes';

			if ( empty( $this->convertion_option ) ) {
				$this->convertion_option = 'off';
			}

			self::$client_id            = (string) $this->get_option('client_id');
			self::$sandbox              = $this->get_option( 'sandbox' ) == 'yes';
			self::$show_debug           = $this->get_option( 'debug' ) == 'yes';
			self::$widget_product       = $this->get_option( 'widget_product' ) == 'yes';
			self::$widget_cart          = $this->get_option( 'widget_cart' ) == 'yes';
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
				if ( ! $this->using_supported_currency() ) {
					add_action( 'admin_notices', array( $this, 'currency_not_supported_message' ) );
				}
                
                add_action( 'init', array( $this, 'sync_orders' ) );

				// Load the form fields.
				$this->init_form_fields();
				$this->validateConnection();
			}
		}

		/**
		 * Generate Text HTML.
		 *
		 * @param  mixed $key
		 * @param  mixed $data
		 * @since  1.0.0
		 * @return string
		 */
		public function generate_html_html( $key, $data )
		{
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

		public function get_kueski_data($force_reload = true)
		{
			if (!self::get_client_id()) {
				return false;
			}
			if (!$force_reload && !is_null($this->api_me)) {
				return $this->api_me;
			}
			$cache_id = 'mp_me_'.md5(self::get_client_id());
			$me = false;
			if (!$force_reload && $me = self::get_metadata(0, $cache_id)) {
				self::debug('Result cache get_kueski_data: '.self::pL($me, true));
				if (isset($me['status'])) {
					if (time() - $me['time'] < 10) {
						if ($me['status'] == 'fail') {
							self::debug('ERROR-get_kueski_data: '.self::pL($me, true));
							return false;
						} else {
							$this->api_me = $me;
							return true;
						}
					}
				}
			}
			try {
				$api = new KueskiLib(
					self::get_client_id(),
					'v'.WC_Kueski::VERSION,
					self::wp_is_mobile() ? "mobile" : "web",
					(bool)self::$sandbox
				);
				$me = $api->isApiKeyValid();
				$me['time'] = time();
				self::set_metadata(0, $cache_id, $me);
				self::debug('Result get_kueski_data: '.self::pL($me, true));
				if (!$me || !isset($me['status']) || $me['status'] == 'fail') {
					self::debug('ERROR-get_kueski_data: '.self::pL($me, true));
					return false;
				}
				self::debug('get_kueski_data: new cache '.$cache_id.' -> '.self::pL($me, true));
				$this->api_me = $me;
				return $me;
			} catch (Exception $e) {
				self::debug('ERROR-get_kueski_data: '.$e->getFile()."[".$e->getLine()."] -> ".$e->getMessage());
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
		/**
		 * Determina si kueski esta disponible
		 *
		 * @return bool
		 */
		public function is_available() {
			$available = false;
			if ( WC()->cart && $this->get_kueski_data( ) ) {
				$ordertotal = (float)wp_kses_data( WC()->cart->total );
				// Test if is valid for use.
				$available = ( 'yes' == $this->settings['enabled'] ) &&
					! empty( self::$client_id ) &&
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
			return $address_kueski;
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
					$description = trim(strip_tags($product->get_description()));
					if (empty($description)) {
						$product2 = new WC_Product($values['product_id']);
						$description = trim(strip_tags($product2->get_description()));
					}
				} else {
					$product = new WC_Product($values['product_id']);
					$description = trim(strip_tags($product->get_description()));
				}
				$item = new stdClass;
				$item->name = $values['name'];
				$item->description = !$description || empty($description)?$values['name']:$description;
				if (strlen($item->description) > 1024) {
					$item->description = substr($item->description, 0, 1020).'...';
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
			//var_dump($order_id);
			$payment = false;
			if (!$payment) {
				$total = $order->get_total();
				if ($total >= (float)$this->api_me['data']['merchant_limits']['min_amount'] && 
							$total <= (float)$this->api_me['data']['merchant_limits']['max_amount']) {
					$url = html_entity_decode( $order->get_checkout_order_received_url( ) );
					if (strpos($url, '?') > 0) {
						$url .= '&return_kueski='.md5($order_id.$total);
					} else {
						$url .= '?return_kueski='.md5($order_id.$total);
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
						"shipping" => $this->getShippingAddress( $order ),
						"billing" => $this->getBillingAddress( $order ),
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
					self::debug("createOrder: ".json_encode($data));
					$api = new KueskiLib(
						self::get_client_id(),
						'v'.WC_Kueski::VERSION,
						self::wp_is_mobile() ? "mobile" : "web",
						(bool)self::$sandbox
					);
					try {
						$payment = $api->createOrder($data);
						var_dump($payment);
						self::debug("createOrder result: ".self::pL($payment, true));
					} catch (Exception $e) {
						self::debug("createOrder $order_id data: ".self::pL($data, true));
						self::debug("createOrder $order_id Exception: ".$e->getFile().'['.$e->getLine().']: '.$e->getMessage());
						$payment = false;
					}
				}
			}
			if ( $payment ) {
				var_dump($payment);
				//self::debug("createOrder $order_id result: ".self::pL($payment['data']->payment_id, true));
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
				$order->update_status('wait-kueski-payment');
				wp_schedule_event( time() + 129600, 'every_kueski_time', 'do_kueski_check_payment', array( (int) $order_id ) );
				if (!self::$modal) {
					wp_redirect($payment['url']);
					return;
				}
				$html = '<p>' . __( 'Thank for your order, please complete the following information to process your order with', 'woocommerce-kueski' ) . ' <a href="https://kueski.me/" target="_blank">© Kueski</a></p>';
				//$html .= '<p><a href="https://kueski.me/" target="_blank"><img src="' . plugins_url( 'images/kueski.png', plugin_dir_path( __FILE__ ) ) . '" /></a></p>';
				$html .= '<span class="kueski-form">
					<a id="run_payment_kueski" class="button alt" 
						href="javascript:void(0);" onclick="runKueski(\'' . esc_url( $payment['url'] ) . '\')">' . __( 'Pay with Kueski', 'woocommerce-kueski' ) . '
					</a>
					<script>var intervalKueski = setInterval(function(){if (typeof jQuery=="undefined") return; clearInterval(intervalKueski); jQuery("#run_payment_kueski").trigger("click")}, 500);</script>
				</span>';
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
				$api = new KueskiLib(
					self::get_client_id(),
					'v'.WC_Kueski::VERSION,
					self::wp_is_mobile() ? "mobile" : "web",
					(bool)self::$sandbox
				);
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
				$decode = $api->decodeJWT($jwt_token);
				if (!$decode) {
					WC_Kueski_Gateway::debug("Result: 'reject' Invalid Token");
					$api->confirmWebhook(array(
						'status' => 'reject',
						'error' => 'Invalid Token'
					));
					exit;
				}
				if ($decode['error']) {
					WC_Kueski_Gateway::debug("Result: 'reject' Invalid Token: ".$decode['error_str']);
					$api->confirmWebhook(array(
						'status' => 'reject',
						'error' => $decode['error_str']
					));
					exit;
				}
				WC_Kueski_Gateway::debug("Result: Validating: ".var_export($decode, true));
				$data = $decode['data'];
				if (!isset($data['order_id']) || empty($data['order_id']) || hash('sha256', $api->getApiSecret().':'.$data['iat']) != $data['jti']) {
					WC_Kueski_Gateway::debug("Result: 'reject' Invalid Hash");
					$api->confirmWebhook(array(
						'status' => 'reject',
						'error' => 'Invalid Hash Token'
					));
					exit;
				}
				wp_clear_scheduled_hook( 'do_kueski_check_payment', array( (int) $data['order_id'] ) );
				$order = new WC_Order( $data['order_id'] );
				if (abs($order->get_total() - $data['amount']) > 1.0) {
					$order->update_status( 'failed', __( 'Kueski: Amount is invalid.', 'woocommerce-kueski' ) . " -> " . $order->get_total().' diff of '.$input['amount'] );
					self::debug("Result: 'reject' 1 > ".$order->get_total().' - '.$data['amount']);
					$api->confirmWebhook(array('status' => 'reject', 'error' => 'Incorrect Amount'));
				}
				if ($data['status'] == 'approved') {
					$order->add_order_note( __( 'Kueski: Payment approved.', 'woocommerce-kueski' ) );
					$order->payment_complete();
					if ( $this->mp_completed ) {
						$order->update_status( 'completed', __( 'Kueski: Order processed.', 'woocommerce-kueski' ) );
					}
					self::debug("Result: 'accept'");
					$api->confirmWebhook(array('status' => 'accept', 'error' => ''));
				}
				$order->update_status( 'failed', __( 'Kueski: Transaction was declined.', 'woocommerce-kueski' ) );
				if (in_array($data['status'], array('canceled', 'denied', 'reject'))) {
					$api->confirmWebhook(array('status' => 'ok'));
				} else {
					$api->confirmWebhook(array('status' => 'reject', 'error' => 'Incorrect status '.$input['status']));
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

			$order = new WC_Order( $order_id );

			$order->add_order_note( __( 'Kueski: Payment approved.', 'woocommerce-kueski' ) );
			$order->update_status( 'completed', __( 'Kueski: Order processed.', 'woocommerce-kueski' ) );
	
			if (isset($_GET['transaction_id']) && $_GET['transaction_id']) {
				$transaction_id = $_GET['transaction_id'];
				self::set_metadata(
					$order_id,
					'payment_id',
					$transaction_id
				);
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
		 * Load JS for Kueski from middleware.
		 *
		 * @return void.
		 */
		public function hook_js( $order_id ) {
			wp_enqueue_script( 'wc-kueskijs', 'https://dev-kueski.lievant.com.mx/api/main.js', array( 'jquery' ), WC_Kueski::VERSION, true );
			
			global $wp_query;
			$color = '';
			
			if(isset($wp_query->query['post_type']) && $wp_query->query['post_type'] == 'product' && isset($wp_query->query['product'])){
				$type = $wp_query->query['post_type'];
				$price = wc_get_product()->get_price();
				$name = wc_get_product()->get_title();
				$color = self::$color_schema;
				$checkout = false;
			} else if ((isset($wp_query->queried_object->post_content) && strpos($wp_query->queried_object->post_content, '[woocommerce_cart]')) || ( isset($wp_query->queried_object->post_content) && strpos($wp_query->queried_object->post_content, '[woocommerce_checkout]'))){
				$type = 'cart';
				$name = '';
				$color = self::$color_schema_cart;
				$price = WC()->cart->total;
				if (strpos($wp_query->queried_object->post_content, '[woocommerce_checkout]')){
					$checkout = true;
					$color = self::$color_schema_checkout;
					wp_localize_script( 'wc-kueskijs', 'wc_kueski_context_order',
						array(
							'prueba'  => "holaaaa",
						)	
					);
				} else {
					$checkout = false;
				}
			} else {
				$type='';
				$name = '';
				$price = '';
				$checkout = false;
			}

			wp_localize_script( 'wc-kueskijs', 'wc_kueski_context',
				array(
					'home_url'  => home_url(),
					'public_key' => self::$client_id,
					'color' => $color,
					'fontSize' => self::$font_size,
					'textAlign' => self::$text_aling,
					'sandbox' => self::$sandbox,
					'productName' => $name,
					'price' => $price,
					'type' => $type,
					'version' => WC_Kueski::VERSION,
					'checkout' => $checkout,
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
			$this->hook_js($order_id);
			echo $this->generate_form( $order_id );
		}

		static private function get_client_id() {
			if ( ! self::$is_load ) {
				self::$is_load = new WC_Kueski_Gateway();
			}
			return self::$client_id;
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

		public function no_conexion_middleware() {
			echo '<div class="notice notice-warning is-dismissible"><p><strong>' . __( 'Kueski', 'woocommerce-kueski' ) . '</strong>: No se logro conectar con el middleware.</p></div>';
		}

		public function conexion_middleware() {
			echo '<div class="notice notice-success is-dismissible"><p><strong>' . __( 'Kueski', 'woocommerce-kueski' ) . '</strong>: Conectado al middleware.</p></div>';
		}


		/**
			* Error de client_secret vacio
			*
			* @return string Error.
			*/
		/*public function client_secret_missing_message() {
			echo '<div class="error"><p><strong>' . __( 'Kueski', 'woocommerce-kueski' ) . '</strong>: ' . sprintf( __( 'Please input a Private Key. %s', 'woocommerce-kueski' ), '<a href="' . $this->admin_url() . '">' . __( 'Click aqui para configurarlo!', 'woocommerce-kueski' ) . '</a>' ) . '</p></div>';
		}*/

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

		/**
			* Error de moneda no soportada
			*
			* @return string
			*/
		public function currency_not_supported_message() {
			echo '<div class="error"><p><strong>' . __( 'Kueski', 'woocommerce-kueski' ) . '</strong>: ' . sprintf( __( 'Unsupported currency <code>%s</code>. Please activate a conversion rate in the module configuration or use one of the following currencies: USD, EUR.', 'woocommerce-kueski' ), get_woocommerce_currency() ) . '</p></div>';
		}

		public function validateConnection()
		{
			$data = $this->get_post_data();
			
			if(!empty(self::$client_id) && !empty($data)) {
				$api = new KueskiLib(
					$data['woocommerce_kueski-gateway_client_id'],
					'kueski_woocommerce',
					'v'.WC_Kueski::VERSION,
					'checkout_button',
					self::wp_is_mobile() ? "mobile" : "web",
					(bool)self::$sandbox
				);

				$validate = $api->conexionMiddleware();

				if (is_null($validate) || !$validate) {
					add_action('admin_notices', array( $this, 'no_conexion_middleware' ));
				}else if (json_decode($validate) == "invalido"){
					add_action('admin_notices', array( $this, 'no_conexion_middleware' ));
				}else if (json_decode($validate)[0]->public_key == $data['woocommerce_kueski-gateway_client_id']) {
					add_action('admin_notices', array( $this, 'conexion_middleware' ));
					self::$connected = true;
				}
				
			}
		}

        static public function sync_orders()
        {
            $args = array(
                'payment_method' => 'kueski-gateway',
                'status' => 'wait-kueski-payment',
                'limit' => 3,
            );
            $orders = wc_get_orders( $args );
            if( count( $orders ) == 0){
                return;
            }

            $payment_ids = array();
            $order_collection = array();

            foreach ($orders as $order) {
                $order_id  = $order->get_id();
                $order_payment = $order->get_payment_method();
                $order_status  = $order->get_status();
                $payment_id = self::get_metadata( $order_id, 'payment_id' );
                array_push($payment_ids, $payment_id);
                $order_collection[$order_id] = $payment_id;
            }
            
            $ids = implode(',', $payment_ids);
            
            $url = 'https://dic28kp.free.beeceptor.com/payments';
            $api_key = self::get_client_id();

            $fields = array('payment_ids' => $ids, 'key' => $api_key);
            $post = json_encode($fields);

            $header = array(
                "Authorization: Bearer {$api_key}",
                'Content-Type: application/json',
            );
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            //curl_setopt($ch, CURLOPT_PORT, 8080);
            //curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 0); 
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);
            //curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
            $result = curl_exec($ch);

            if (curl_errno($ch)) {
                self::debug("Error Sync Orders " . curl_error($ch));
                return;
            }

		    curl_close($ch);

            $result = json_decode($result, true);

            if( $result['code'] == 200 ){
                $payment_status = $result['data'];
                foreach ($orders as $order) {
                    $order_id  = $order->get_id();
                    $payment_id = $order_collection[$order_id];
                    $status = $payment_status[$payment_id];
                    $new_status = '';
                    
                    switch ( $status ) {
                        case 'canceled':
                        case 'reject':
                        case 'denied':
                            $new_status = 'cancelled';
                            break;
                        case 'failed':
                            $new_status = 'failed';
                            break;
                    }

                    if( $status == 'approved'){
                        $order->add_order_note( __( 'Kueski: Payment approved.', 'woocommerce-kueski' ) );
					    $order->payment_complete();
                    }else{
                        if( $new_status != '' ){
                            $order->update_status( $new_status, __( 'Kueski: Transaction was declined.', 'woocommerce-kueski' ) );
                        }
                    }
                }
            }
        }
	}
endif;