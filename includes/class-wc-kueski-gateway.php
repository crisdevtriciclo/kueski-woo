<?php

/**
 * Payment Gateway for Kueski Pay.
 *
 * @author    Kueski <info@kueski.com>
 * @copyright 2024 Kueski
 * @license   Commercial use allowed (Non-assignable & non-transferable), can modify source-code but cannot distribute modifications (derivative works).
 */

if (!class_exists('WC_Payment_Gateway')) {
    return;
}

class WC_Kueski_Gateway extends WC_Payment_Gateway
{

    public function __construct()
    {
        $this->id                 = 'kueski-gateway';
        $this->method_title       = __('Kueski', 'woocommerce-kueski');
        $this->method_description = __('Kueski Gateway Description', 'woocommerce-kueski');

        $this->title              = __('Elige cuántas quincenas, sin tarjeta de crédito.', 'woocommerce-kueski');
        $this->description        = __('<strong>Al pagar con kueski Pay</strong><ul style="margin-left:0;"><li style="list-style:disc !important">Compras ahora y terminas de pagar después</li><li style="list-style:disc !important">Eliges el número de quincenas</li><li style="list-style:disc !important">Puedes comprar en miles de comercios afiliados</li></ul>', 'woocommerce-kueski');

        $this->init_form_fields();
        $this->init_settings();

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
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

    public function init_form_fields()
    {
        $this->form_fields = include plugin_dir_path(dirname(__FILE__)) . 'admin/data-settings-kueski.php';
    }


    public function process_payment($order_id)
    {
        $order = wc_get_order($order_id);
        $order->payment_complete();

        return array(
            'result'   => 'success',
            'redirect' => $this->get_return_url($order),
        );
    }
}
