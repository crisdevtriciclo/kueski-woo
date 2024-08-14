<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Kueski_Gateway_Refund 
{
    private $settings;
    private $api;

    public function __construct($settings)
    {
        $this->settings = $settings->get_settings();
        $this->api = new WC_Kueski_Gateway_Api($this->settings);
    }

    public function kueski_add_refund_metabox(){
        add_meta_box(
            'kueski-metabox-refund',
            __( 'Kueski Refund', 'kueski-gateway' ),
            array($this, 'kueski_render_metabox_refund'),
            'shop_order',
            'normal',
            'default'
        );
    }

    public function kueski_render_metabox_refund($post){
        
        $order = wc_get_order($post->ID);
        $order_number = $order->get_order_number();
        $order_total = $order->get_total();
        $refunded_total = $order->get_total_refunded();
        $payment_id = $order->get_meta('kp_payment_id');
        $available_for_refund = $order_total - $refunded_total;

        ?>
        <form id="kueski_refund_form">
        <p><strong><?php esc_html_e('Monto de la orden: ', 'kueski-gateway')?></strong><?php echo esc_html($order_total)?></p>
        <p><strong><?php esc_html_e('Monto reembolsado: ', 'kueski-gateway')?></strong><?php echo esc_html($refunded_total)?></p>
        <p><strong><?php esc_html_e('Monto disponible para reembolso: ', 'kueski-gateway')?></strong><?php echo esc_html($available_for_refund)?></p>

        <p><?php esc_html_e('Monto a reembolsar:') ?></p>
        <input type="number" step="0.01" min="0" id="kueski_refund_amount" max="<?php echo esc_attr( $available_for_refund );?>">
        <input type="hidden" id="kueski_refund_payment_id" value="<?php echo esc_attr( $payment_id );?>">
        
        <p><button type="button" id="kueski_refund_button" class="button-primary"><?php echo esc_attr_e('Aceptar', "kueski-gateway")?></button></p>
        </form>
        

        <?php
    }

    public function kueski_refund_enqueue_scripts($hook){
        if('post.php' !== $hook || 'shop_order' !== get_post_type()) {
            return;
        }

        wp_enqueue_script('kueski_refund_script', plugin_dir_url(__FILE__).'../assets/js/kueski_refund.js',
                                array('jquery'), null, true);
        
        wp_localize_script('kueski_refund_script', 'kueski_refund_vars', array(
            'kueski_refund_nonce' => wp_create_nonce('kueski_process_refund_nonce')
        ));

    }

    public function kueski_process_refund_ajax() {

        // $order_id = 20;
        // $refund_amount = 20;
        // $order = wc_get_order($order_id);
        // $order_items = $order->get_items();
        // $line_items = array();

        // foreach($order_items as $item_id => $item){
        //     $qty_to_refund = 1;
        //     $refund_total = $item->get_total() / $item->get_quantity() * $qty_to_refund;
        //     $refund_tax = array();

        //     foreach( $item->get_taxes()['total'] as $tax_id => $tax_total ){
        //         $refund_tax[$tax_id] = $tax_total / $item->get_quantity() * $qty_to_refund;
        //     }

        //     $line_items[$item_id] = array(
        //         'qty' => $qty_to_refund,
        //         'refund_total' => $refund_total,
        //         'refund_tax' => $refund_tax
        //     );

        // }

        // $refund = wc_create_refund(array(
        //     'amount' => $refund_amount,
        //     'reason' => __('Reembolso', 'kueski-gateway'),
        //     'order_id' => $order_id,
        //     'line_items' => $line_items
        // ));

        // if( is_wp_error($refund) ){
        //     $message = $refund->get_error_message();
        //     wp_send_json_error( array('message' => 'error') );    
        // }

        // Validate nonce
        if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ 'kueski_refund_nonce' ] ) ), 'kueski_process_refund_nonce' ) ) {
            wp_send_json_error(array('message' => 'Nonce verification failed.'));
            wp_die();
        }

        $refund_amount = isset( $_POST['refund_amount'] ) ? sanitize_text_field($_POST['refund_amount']) : null;
        $payment_id = isset( $_POST['payment_id'] ) ? sanitize_text_field($_POST['payment_id']) : null;

        $response = $this->api->kueskiRefundOrder($payment_id, $refund_amount);

        wp_send_json_success( $response );
    }
}