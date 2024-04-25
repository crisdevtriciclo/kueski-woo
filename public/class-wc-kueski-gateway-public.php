<?php

/**
 * The public functionality of the plugin.
 *
 * Defines the plugin name, version
 * and enqueue the adminstylesheet and JavaScript.
 * 
 **/

class WC_Kueski_Gateway_Public
{
    /**
     * The plugin ID.
     *
     * @access   private
     * @var      string    $plugin_name
     */
    private $plugin_name;

    /**
     * The plugin version.
     *
     * @access   private
     * @var      string    $version
     */
    private $version;

    /**
     * The plugin options.
     *
     * @access   private
     * @var      array    $options
     */
    private $options;

    public function __construct($plugin_name, $version, $options)
    {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
        $this->options = $options;
    }

    public function display_widget_product()
    {
        global $product;
        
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
        
        $this->display_widget($price, 'product', $product->get_title());
    }

    public function display_widget_cart(){
        $this->display_widget(WC()->cart->total);
    }

    public function display_widget_checkout(){
        $this->display_widget(WC()->cart->total);
    }


    public function display_widget($price, $type = 'cart', $name = false)
    {
        $price = (int)($price * 100.0);
        $cdn = $this->options['sandbox'] ? 'sandbox-' : '';
        $sandbox = $this->options['sandbox'] ? '&sandbox=true' : '';
        $client_id = $this->options['client_id'];
        if ($type == 'product') {
            $color_schema = $this->options['color_scheme'];
        } else if ($type == 'cart') {
            $color_schema = $this->options['color_scheme_cart'];
        } else if ($type == 'checkout') {
            $color_schema = $this->options['color_scheme_checkout'];
        }
        $font_size = $this->options['font_size'];
        $text_aling = $this->options['text_align'];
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
						src="https://<?php echo $cdn; ?>cdn.kueskipay.com/widgets.js?authorization=<?php echo $client_id.$sandbox; ?>&integration=woocommerce&version=v<?php echo $this->version; ?>">
						</script>
            </div>
        </div>
    <?php
    }

    public function add_widget_init()
    {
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
}
