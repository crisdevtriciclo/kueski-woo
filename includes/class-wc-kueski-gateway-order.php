<?php
if ( ! defined( 'ABSPATH' ) ) exit;
class Kueski_Gateway_Order
{

    private $settings;

    /**
     * Constructor for Kueski Gateway Order class
     *
     * @param array $settings The gateway settings configuration
     */
    public function __construct($settings)
    {
        $this->settings = $settings;
    }


    /**
     * Creates the order payload for Kueski payment processing
     *
     * @param WC_Order $order The WooCommerce order object
     * @param array $merchant_data Merchant configuration data including limits
     * @return array|false The formatted order payload or false if validation fails
     */
    public function getOrderPayload($order, $merchant_data)
    {
        $order_id = method_exists($order, 'get_id') ? $order->get_id() : $order->id;
        $total = $order->get_total();
        $data = array();
        $currency = get_woocommerce_currency();
        
        if (
            $total <= (float)$merchant_data['data']['merchant_limits']['min_amount'] ||
            $total >= (float)$merchant_data['data']['merchant_limits']['max_amount']
        ){
            return false;
        }

        $details = $this->get_details_from_order($order);

        Kueski_Gateway_Helper::debug("Discounts value: " . $details['discounts'] . " (is " . ($details['discounts'] > 0 ? "positive" : ($details['discounts'] < 0 ? "negative" : "zero")) . ")");

        if ($details['discounts'] > 0) {
            $details['discounts'] = -abs($details['discounts']);
        }

        $data = array(
            'description' => 'Orden Nro ' . $order_id,
            'order_id' => (string) $order_id,
            "amount" => array(
                'total' => (float)$details['order_total'],
                "currency" => $currency,
                "details" => array(
                    'subtotal' => (float)$details['total_item_amount'],
                    'shipping' => (float)$details['shipping'],
                    'tax' => (float)$details['order_tax'],
                    'handling_fee' => (float)$details['handling_fee'],
                    'discount' => $details['discounts']
                )
            ),
            "items" => $details['items'],
        );

        $shipping_address = $this->getShippingAddress( $order );
        if ($shipping_address) {
            $data['shipping'] = $shipping_address;
        }

        $callbacks = $this->create_callbacks($order);
        $data['callbacks'] = $callbacks;

        $order = $data;
        $order = array(
            'order' => $data
        );
        
        Kueski_Gateway_Helper::debug(
            "Result payment data: ".
            Kueski_Gateway_Helper::serialize($order, true)
        );

        return $order;
    }

    /**
     * Creates callback URLs for different payment states
     *
     * @param WC_Order $order The WooCommerce order object
     * @return array Array containing callback URLs for success, reject, canceled, and failed states
     */
    public function create_callbacks($order)
    {
        $order_id = method_exists($order, 'get_id') ? $order->get_id() : $order->id;
        
        $url = get_home_url();
        $encrypted_order_id = Kueski_Gateway_Encryptor::encryptData($order_id, $this->settings['client_id']);
        $url = $url.'?kp-conciliation=true&order_id='.$encrypted_order_id;
        $nonce = wp_create_nonce('kp_in_cociliate');
        $nonced_url = add_query_arg('kp_in_cociliate_nonce', $nonce, $url);

        $callbacks = array(
            'on_success' => $nonced_url.'&payment_status=success',
            'on_reject' => $nonced_url.'&payment_status=reject',
            'on_canceled' => $nonced_url.'&payment_status=canceled',
            'on_failed' => $nonced_url.'&payment_status=failed'
        );

        return $callbacks;
    }

    /**
     * Extracts and calculates order details including totals, taxes, shipping, and discounts
     *
     * @param WC_Order $order The WooCommerce order object
     * @return array Array containing calculated order details (totals, taxes, shipping, discounts, items)
     */
    protected function get_details_from_order($order)
    {
        $details = array();
        $decimals = $this->settings['decimals'];

        $order_total = $order->get_total();
        $order_subtotal = $order->get_subtotal();
        $order_tax = $order->get_total_tax();
        $shipping = $order->get_shipping_total();
        $total_discount = $order->get_total_discount();
        $handling_fee = 0;

        // $order_subtotal = 220.00;

        // $order_total = 4330.53;
        // $order_subtotal = 4511.13;
        // $order_tax = $order->get_total_tax();
        // $shipping = 125;
        // $total_discount = $order->get_total_discount();

        Kueski_Gateway_Helper::debug("Total discount: " . $total_discount);

        // Obtener fees extras de la orden
        $extra_fees = $order->get_fees();
        $total_extra_fees = 0;

        // Kueski_Gateway_Helper::debug("Processing extra fees for order.");
        // if (!empty($extra_fees)) {
        //     foreach ($extra_fees as $fee) {
        //         $total_extra_fees += (float) $fee->get_total();
        //         Kueski_Gateway_Helper::debug("Extra fee found: " . $fee->get_name() . " - Amount: " . $fee->get_total());
        //     }
        //     $handling_fee = $total_extra_fees;
        //     Kueski_Gateway_Helper::debug("Total extra fees: " . $total_extra_fees);
        // }

        /** If the get_subtotal() method is not available, calculate the subtotal manually. */
        if (!$order_subtotal) {
            Kueski_Gateway_Helper::debug("Calculating order subtotal manually.");
            $order_subtotal = 0;
            foreach ($order->get_items() as $item) {
                $order_subtotal += $item->get_subtotal();
            }
        }

        /** Calculate total **/
        $calculated_total = round( 
            round($handling_fee, $decimals) +
            round($order_subtotal, $decimals) + 
            round($order_tax, $decimals) + 
            round($shipping, $decimals) - 
            round($total_discount, $decimals), 
            $decimals 
        );

        Kueski_Gateway_Helper::debug("Order total from WooCommerce: " . $order_total);
        Kueski_Gateway_Helper::debug("Calculated total: " . $calculated_total);
        $difference = (float)$order_total - (float)$calculated_total;
        Kueski_Gateway_Helper::debug("Difference: " . $difference . " (is " . ($difference > 0 ? "positive" : ($difference < 0 ? "negative" : "zero")) . ")");


        // if ($difference < 0) {
        //     Kueski_Gateway_Helper::debug("Difference is negative: " . $difference);
        //     $total_discount = abs((float)$difference) + (float)$total_discount;
        //     Kueski_Gateway_Helper::debug("Updated total discount: " . $total_discount);
        // }

        // if ($difference > 0) {
        //     Kueski_Gateway_Helper::debug("Difference is positive: " . $difference);

        // }

        // Verify against the actual WooCommerce total
        // if ((float)$order_total !== (float)$calculated_total) {
        //     $difference = (float)$calculated_total - (float)$order_total;
        //     $total_discount = (float)$difference + (float)$total_discount;
        //     Kueski_Gateway_Helper::debug("Difference in calculated total: " . $difference);
        //     Kueski_Gateway_Helper::debug("New discount: " . $total_discount);
        // }

        if ((float)$order_total !== (float)$calculated_total) {
            $difference = (float)$order_total - (float)$calculated_total;

            if ($difference < 0) {
                Kueski_Gateway_Helper::debug("Difference is negative: " . $difference);
                $total_discount = abs((float)$difference) + (float)$total_discount;
                Kueski_Gateway_Helper::debug("Updated total discount: " . $total_discount);
            }

            if ($difference > 0) {
                Kueski_Gateway_Helper::debug("Difference is positive: " . $difference);

            }

            Kueski_Gateway_Helper::debug("Difference in calculated total: " . $difference);
            Kueski_Gateway_Helper::debug("New discount: " . $total_discount);
        }

        $details = array(
            'order_tax'         => round($order_tax, $decimals),
            'shipping'          => round($shipping, $decimals),
            'discounts'         => round($total_discount, $decimals),
            'handling_fee'     => round($handling_fee, $decimals),
            'total_item_amount' => round($order_subtotal, $decimals),
            'order_total'      => round($order_total, $decimals),
            'items'             => $this->get_line_items_from_order($order, $order_subtotal),
        );
        
        return $details;
    }

    /**
     * Extracts line items from the order and formats them for Kueski API
     *
     * @param WC_Order $order The WooCommerce order object
     * @param float $ototal The order total for discount calculations
     * @return array Array of formatted line items with name, description, quantity, price, currency, and SKU
     */
    protected function get_line_items_from_order($order, $ototal)
    {
        $decimals = $this->settings['decimals'];
        $items = array();
        $currency = get_woocommerce_currency();
        $total = 0;
        $total_tax = 0;
        foreach ($order->get_items() as $cart_item_key => $values) {
            $amount     =  round($values['line_subtotal'] / $values['qty'], $decimals);
            $total      += round($amount * $values['qty'], $decimals);
            $total_tax  += round($values['line_subtotal_tax'], $decimals);
        }
        $discount_total = ($total + $total_tax) - $ototal;
        $dtotal = $discount_total * (1.0 - $total_tax / $total);
        $dtax = $discount_total * ($total_tax / $total);
        $rounded_total = 0;
        $rounded_total_tax = 0;
        foreach ($order->get_items() as $cart_item_key => $values) {
            $d  = $dtotal * ($values['line_subtotal'] / $total);
            $amount             =  $values['line_subtotal'];
            $amount             -= $d;
            $rounded_total      =  round($amount / $values['qty'], $decimals);

            $d = $total_tax > 0 ? ($dtax * ($values['line_subtotal_tax'] / $total_tax)) : 0.0;
            $amount             = $values['line_subtotal_tax'];
            $amount             -= $d;
            $rounded_total_tax  = round($amount, $decimals);

            if ((int)$values['variation_id'] > 0) {
                $product = new WC_Product_Variation($values['variation_id']);
                $description = trim(wp_strip_all_tags($product->get_short_description()));
                if (empty($description)) {
                    $product2 = new WC_Product($values['product_id']);
                    $description = trim(wp_strip_all_tags($product2->get_short_description()));
                }
            } else {
                $product = new WC_Product($values['product_id']);
                $description = trim(wp_strip_all_tags($product->get_short_description()));
            }

            $item = new stdClass;
            $item->name = $values['name'];
            $item->description = !$description || empty($description) ? $values['name'] : $description;
            
            $item->description = Kueski_Gateway_Helper::remove_emojis($item->description);
            $item->description = Kueski_Gateway_Helper::clean_string($item->description);
            
            if (strlen($item->description) > 128) {
                $item->description = substr($item->description, 0, 124) . '...';
            }
            $item->description = trim( $item->description ) == '' ? $item->name : $item->description;
            $item->quantity = (int)$values['qty'];
            $item->price = $rounded_total;
            $item->currency = $currency;
            $item->sku = $product->get_sku();
            
            $items[] = $item;
        }

        return $items;
    }

    /**
     * Extracts and formats shipping address from the order
     *
     * @param WC_Order $order The WooCommerce order object
     * @return stdClass|false Formatted shipping address object or false if validation fails
     */
    private function getShippingAddress($order) {
        $address_kueski = new stdClass;
        $address_kueski->name = new stdClass;
        $address_kueski->address = new stdClass;
        $address_kueski->name->name = $order->get_shipping_first_name();
        $address_kueski->name->last = $order->get_shipping_last_name();
        $address_kueski->address->address = $order->get_shipping_address_1();
        if( $order->get_shipping_address_2() != '')
        {
            $address_kueski->address->interior = $order->get_shipping_address_2();
        }
        $address_kueski->address->city = $order->get_shipping_city();
        $address_kueski->address->state = $order->get_shipping_state();
        $address_kueski->address->zipcode = $order->get_shipping_postcode();
        $address_kueski->address->country = $order->get_shipping_country();
        $address_kueski->phone_number = $order->get_billing_phone();
        $address_kueski->email = $order->get_billing_email();
        $valid_address = $this->validate_object_properties($address_kueski);

        if (!$valid_address) {
            return false;
        }

        return $address_kueski;
    }

    /**
     * Recursively validates all properties of an object to ensure they are not null or empty
     *
     * @param stdClass $address The address object to validate
     * @return bool True if all properties are valid, false otherwise
     */
    private function validate_object_properties($address) {
        $is_valid = true;

        foreach ($address as $key => $value) {
            if (is_object($value)) {
                if (!$this->validate_object_properties($value)) {
                    $is_valid = false;
                    break;
                }
            } else {
                if (!$this->validate_property($address, $key)) {
                    $is_valid = false;
                    break;
                }
            }
        }

        return $is_valid;
    }

    /**
     * Validates a single property of an object to ensure it's not null or empty
     *
     * @param stdClass $object The object containing the property
     * @param string $key The property key to validate
     * @return bool True if the property is valid (not null or empty), false otherwise
     */
    private function validate_property($object, $key){
        $value = $object->$key;

        if (is_null($value) || $value == ''){
            return false;
        }else {
            return true;
        }

    }
}
