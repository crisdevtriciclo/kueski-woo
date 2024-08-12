<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Kueski_Gateway_Refund 
{
    private $settings;

    public function __construct($settings)
    {
        $this->settings = $settings;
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
        $available_for_refund = $order_total - $refunded_total;
        
        ?>
        <form id="kueski_refund_form">
        <p><strong><?php esc_html_e('Monto de la orden: ', 'kueski-gateway')?></strong><?php echo esc_html($order_total)?></p>
        <p><strong><?php esc_html_e('Monto reembolsado: ', 'kueski-gateway')?></strong><?php echo esc_html($refunded_total)?></p>
        <p><strong><?php esc_html_e('Monto disponible para reembolso: ', 'kueski-gateway')?></strong><?php echo esc_html($available_for_refund)?></p>

        <p><?php esc_html_e('Monto a reembolsar:') ?></p>
        <input type="number" step="0.01" min="0" max="<?php echo esc_attr( $available_for_refund );?>">

        <p><button type="button" id="kueski_refund_button" class="button-primary"><?php echo esc_attr_e('Aceptar', "kueski-gateway")?></button></p>
        </form>
        

        <?php
    }
}