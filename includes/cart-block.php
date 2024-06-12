<?php
if (!defined('ABSPATH')) {
    exit; // Salir si se accede directamente.
}

function tp_widget_cart_enqueue_scripts() {
    echo 'Cargando scripts <br>';
    wp_enqueue_script(
        'tp-widget-cart-block',
        plugins_url('src/block.js', __FILE__),
        array('wp-blocks', 'wp-element', 'wp-editor'),
        filemtime(plugin_dir_path(__FILE__) . 'src/block.js')
    );

    wp_enqueue_style(
        'tp-widget-cart-style',
        plugins_url('style.css', __FILE__),
        array(),
        filemtime(plugin_dir_path(__FILE__) . 'style.css')
    );
}
// add_action('enqueue_block_assets', 'tp_widget_cart_enqueue_scripts');

function tp_widget_cart_register_block() {
    // echo '<br>registrando<br>';
    register_block_type('tp-widget-cart/tp-widget', array(
        'render_callback' => 'tp_widget_cart_render_block'
    ));
}
// add_action('init', 'tp_widget_cart_register_block');

function tp_widget_cart_render_block($attributes) {
    return '<div class="tp-widget-cart">
                banner cart 
                <img src="URL_DE_TU_BANNER" alt="Mi Banner" />
            </div>';
}





function tp_widget_detect_is_block_template() {
    // Verificar si la página del carrito está construida con bloques

    // echo 'verificando si es bloque';
    // echo '<br>';
    if (is_cart()) {
        $post = get_post(wc_get_page_id('cart'));
        if (has_blocks($post->post_content)) {
            return true;
        }
    }

    // Verificar si la página del producto está construida con bloques
    if (is_product()) {
        echo 'es producto';
        global $post;
        if (has_blocks($post->post_content)) {
            return true;
        }
    }

    // return false;
}



function tp_widget_cart_insert_banner( $block_content, $block ) {
    // echo '<br>';
    // echo $block['blockName'];

    $block_name = 'woocommerce/proceed-to-checkout-block';
    
    if( tp_widget_detect_is_block_template() ){
        // echo '<br >se muestra widget con bloques <br>';
        if ( $block_name === $block['blockName'] ) {
            $banner_content = '<div class="tp-widget-cart">
                    Mi contenido carrito
                    <img src="URL_DE_TU_BANNER" alt="Mi widget" />
                </div>';
    
                $block_content .= $banner_content;
            // $block_content = str_replace('</div>', $banner_content.'</div>', $block_content);
        }
    }

    

    // if ( 'woocommerce/cart-totals-block' === $block['blockName'] ) {
    //     $banner_content = '<div class="tp-widget-cart">
    //             Mi contenido 2
    //             <img src="URL_DE_TU_BANNER" alt="Mi widget" />
    //         </div>';
    //     $block_content =str_replace('</div>', $banner_content.'</div>', $block_content);
    // }

    // if ( 'woocommerce/cart-order-summary-subtotal-block' === $block['blockName'] ) {
    //     $banner_content = '<div class="tp-widget-cart">
    //             Mi contenido 3
    //             <img src="URL_DE_TU_BANNER" alt="Mi widget" />
    //         </div>';
    //     $block_content =str_replace('</div>', $banner_content.'</div>', $block_content);
    // }

    return $block_content;
}
// add_filter( 'render_block', 'tp_widget_cart_insert_banner', 10, 2 );

