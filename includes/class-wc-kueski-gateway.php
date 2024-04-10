<?php
class WC_Kueski_Gateway extends WC_Payment_Gateway {
  
  // Constructor method
  public function __construct() {
    $this->id                 = 'kueski-gateway';
    $this->method_title       = __( 'Kueski', 'woocommerce-kueski' );
    $this->method_description = __('Accept payments through My Custom Gateway', 'my-custom-gateway');
    
    $this->title                    = __( 'Elige cuántas quincenas, sin tarjeta de crédito.', 'woocommerce-kueski' );
	$this->description              = __( '<strong>Al pagar con kueski Pay</strong><ul style="margin-left:0;"><li style="list-style:disc !important">Compras ahora y terminas de pagar después</li><li style="list-style:disc !important">Eliges el número de quincenas</li><li style="list-style:disc !important">Puedes comprar en miles de comercios afiliados</li></ul>', 'woocommerce-kueski' );
    // Other initialization code goes here
    
    $this->init_form_fields();
    $this->init_settings();
    
    add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
  }
  
  public function init_form_fields() {
    $this->form_fields = array(
      'enabled' => array(
        'title'   => __('Enable/Disable'),
        'type'    => 'checkbox',
        'label'   => __('Enable My Custom Gateway'),
        'default' => 'yes',
      ),
      'client_id' => array(
		'title' => __( 'Kueski API Key', 'woocommerce-kueski' ),
		'type' => 'text',
		'description' => __( 'Input the Public Key of Kueski.', 'woocommerce-kueski' ),
		'default' => '',
	    ),
      // Add more settings fields as needed
    );
  }
  
  // Process the payment
  public function process_payment($order_id) {
    $order = wc_get_order($order_id);
    
    // Implement your payment processing logic here
    
    // Mark the order as processed
    $order->payment_complete();
    
    // Redirect to the thank you page
    return array(
      'result'   => 'success',
      'redirect' => $this->get_return_url($order),
    );
  }
  
}
