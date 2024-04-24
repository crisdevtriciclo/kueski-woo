<?php
if (defined('PHP_SESSION_NONE') && session_id() == PHP_SESSION_NONE || session_id() == '') {
    session_start();
}
$color_schema = array("black" => "Negro", "white" => "Blanco");
$font_size = array("12" => "12", "14" => "14", "16" => "16");
$text_aling = array("left" => "Izquierda", "right" => "Derecha");
$log_url = home_url('/wp-content/plugins/woocommerce-kueski/logs/index.php?token=' . md5($_SERVER['HTTP_HOST'] . gmdate('Ymd') . session_id()));

return array(
    'img' => array(
        'title' => __('', 'woocommerce-kueski'),
        'type' => 'html',
        'description' => '
			<a href="https://www.kueskipay.com/para-comercios/como-funciona?utm_source%3Dwocmce%26utm_medium%3Do_web%26utm_campaign%3Dpro_bis_prt__20_2_2023%26utm_term%3Dcnn%26utm_content%3Dnh%23form-registro-merchant&hl=es&sa=D&source=meet" target="_blank">
				<img style="max-width:100%;" src="/wp-content/plugins/woocommerce-kueski/images/KP_WooCommerce_banner.jpg" >
			</a>',
    ),
    'ipn' => array(
        'title' => __('Manual de Configuración', 'woocommerce-kueski'),
        'type' => 'html',
        'description' => 'Debe informar a kueski que envie las notificaciones a este URL: ' . get_home_url() . '/?ipn-kueski',
    ),
    'enabled' => array(
        'title' => __('Activate', 'woocommerce-kueski'),
        'type' => 'checkbox',
        'label' => __('Activate Kueski', 'woocommerce-kueski'),
        'default' => 'yes',
    ),
    'client_id' => array(
        'title' => __('Kueski API Key', 'woocommerce-kueski'),
        'type' => 'text',
        'description' => __('Input the Public Key of Kueski.', 'woocommerce-kueski'),
        'default' => '',
    ),
    'client_secret' => array(
        'title' => __('Kueski Secret Key', 'woocommerce-kueski'),
        'type' => 'text',
        'description' => __('Input the Private Key of Kueski', 'woocommerce-kueski'),
        'default' => '',
    ),
    'mp_completed' => array(
        'title' => __('Leave orders with payment Accepted in Completed', 'woocommerce-kueski'),
        'type' => 'checkbox',
        'label' => __('Active', 'woocommerce-kueski'),
        'default' => 'no',
        'description' => __('When the payment is approved, the order in WooCommerce will not remain in Processing but in Completed.', 'woocommerce-kueski'),
    ),
    'sandbox' => array(
        'title' => __('Sandbox Mode', 'woocommerce-kueski'),
        'type' => 'checkbox',
        'label' => __('In Sandbox mode you must change the credentials to those of a Sandbox project.', 'woocommerce-kueski'),
        'default' => 'yes',
    ),
    'debug' => array(
        'title' => __('Debug Mode', 'woocommerce-kueski'),
        'type' => 'checkbox',
        'label' => __('Enable Debug file in the directory', 'woocommerce-kueski') .
            ' <a href="' . $log_url . '" target="_blank">/wp-content/plugins/woocommerce-kueski/logs/</a>.',
        'default' => 'yes',
    ),
    'color_scheme' => array(
        'title' => __('Color del widget producto', 'woocommerce-kueski'),
        'type' => 'select',
        'options' => $color_schema,
        'description' => __('Selecciona el color del widget en la página de producto', 'woocommerce-kueski'),
    ),
    'color_scheme_cart' => array(
        'title' => __('Color del widget carrito', 'woocommerce-kueski'),
        'type' => 'select',
        'options' => $color_schema,
        'description' => __('Selecciona el color del widget en el carrito', 'woocommerce-kueski'),
    ),
    'color_scheme_checkout' => array(
        'title' => __('Color del widget checkout', 'woocommerce-kueski'),
        'type' => 'select',
        'options' => $color_schema,
        'description' => __('Selecciona el color del widget en el checkout', 'woocommerce-kueski'),
    ),
    'font_size' => array(
        'title' => __('Tamaño de la fuente', 'woocommerce-kueski'),
        'type' => 'select',
        'options' => $font_size,
        'description' => __('Selecciona el tamaño de fuente del widget.', 'woocommerce-kueski'),
    ),
    'text_align' => array(
        'title' => __('Alineación del texto', 'woocommerce-kueski'),
        'type' => 'select',
        'options' => $text_aling,
        'description' => __('Selecciona la alineación del texto.', 'woocommerce-kueski'),
    ),
);
