<?php

/**
 * The admin functionality of the plugin.
 *
 * Defines the plugin name, version
 * and enqueue the adminstylesheet and JavaScript.
 * 
 **/

class WC_Kueski_Gateway_Admin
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

    public function __construct($plugin_name, $version)
    {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    /**
     * Add the Kueski Gateway to WC Available Gateways
     */
    function wc_kueski_add_gateways($gateways)
    {
        $gateways[] = 'WC_Kueski_Gateway';
        return $gateways;
    }
    /**
     * Require Kueski Gateway Class
     */
    function wc_kueski_gateway_init()
    {
        require_once KUESKI_PATH_ORDER . 'includes/class-wc-kueski-gateway.php';
    }

    public function kueski_links_below_title_begin($links)
    {
        $url = esc_url(admin_url('admin.php?page=wc-settings&tab=checkout&section=kueski-gateway'));
        $settings_link = "<a href='$url'>".__('Setting', 'kueski-gateway')."</a>";

        array_unshift($links,$settings_link);
        return $links;
    }

    public function verify_write_directories(){
        if( isset($_GET['nonce']) ){
            wp_verify_nonce( $_GET['nonce'], 'kp_in_config_nonce');
        }

        if( !isset($_GET['section']) || $this->plugin_name != $_GET['section'] ){
            return;
        }
        
        if( ! function_exists('request_filesystem_credentials') ){
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        $credentials = request_filesystem_credentials( site_url() );

        if( ! WP_Filesystem( $credentials ) ) {
            return;
        }
        global $wp_filesystem;

        $dt1 = dirname(__FILE__) . '/../includes/';
        $dt3 = dirname(__FILE__) . '/../logs/';

        if(!$wp_filesystem->is_writable(dirname($dt1))){
            add_action('admin_notices', array($this, 'directory_includes_nowrite'));
        }
        if(!$wp_filesystem->is_writable(dirname($dt3))){
            add_action('admin_notices', array($this, 'directory_logs_nowrite'));
        }
        
        return;
    }

    public function display_logs(){
        if( ! isset( $_GET['nonce'] ) || 
            ! wp_verify_nonce( $_GET['nonce'], 'kp_display_logs_nonce') ){
                exit('No tienes acceso a esta sección');
        }

        if( ! function_exists('request_filesystem_credentials') ){
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        $credentials = request_filesystem_credentials( site_url() );

        if( ! WP_Filesystem( $credentials ) ) {
            return;
        }
        global $wp_filesystem;

        $dir = plugin_dir_path(__FILE__).'../logs';
        $files = $wp_filesystem->dirlist( $dir );

        if( !$files ) {
            echo 'No se encontraron archivos.';
            return;
        }

        if( ! isset($_GET['month']) ){
            $url = admin_url('admin-post.php?action=kp_display_logs&nonce='.wp_create_nonce('kp_display_logs_nonce'));
            echo "<b>Seleccione el Año-Mes que deseas examinar:</b><br />";
            foreach( $files as $file => $details ){
                if( $details['type'] === 'd' ){
                    $link = '<a href="'.$url.'&month='.$file.'">'.$file.'</a><br>';
                    echo wp_kses_post($link);
                }
            }
        }else{
            $month = $_GET['month'];
            $dir = plugin_dir_path(__FILE__).'../logs/'.$month;
            $files = $wp_filesystem->dirlist( $dir );
            if( !$files ) {
                echo 'No se encontraron archivos.';
                return;
            }
            $month_url = admin_url('admin-post.php?action=kp_display_logs&nonce='.wp_create_nonce('kp_display_logs_nonce'));
            echo '<a href="'.esc_attr($month_url).'">Volver a la lista Mes/año</a><br><br>';

            $url = admin_url('admin-post.php?action=kp_download_logs&nonce='.wp_create_nonce('kp_display_logs_nonce'));
            echo "<b>Seleccione el día que deseas examinar:</b><br />";
            foreach( $files as $file => $details ){
                if( strpos( $file, '.log' ) !== false ){
                    $link = '<a href="'.$url.'&month='.$month.'&file='.$file.'">'.$file.'</a><br>';
                    echo wp_kses_post($link);
                }
                
            }
        }
    }

    public function display_logs_nopriv(){
        exit('No tienes acceso a esta sección');
    }

    public function download_logs(){
        if( ! isset( $_GET['nonce'] ) || 
            ! wp_verify_nonce( $_GET['nonce'], 'kp_display_logs_nonce') ){
                exit('No tienes acceso a esta sección');
        }

        if( ! function_exists('request_filesystem_credentials') ){
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        $credentials = request_filesystem_credentials( site_url() );

        if( ! WP_Filesystem( $credentials ) ) {
            return;
        }
        global $wp_filesystem;

        $month = $_GET['month'];
        $file_name = $_GET['file'];
        $log_file = plugin_dir_path(__FILE__).'../logs/'.$month.'/'.$file_name;
        $log_content = $wp_filesystem->get_contents( $log_file );

        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="'.$file_name.'"');
        header('Content_lenght: ' . $wp_filesystem->size($log_file));
        echo wp_kses_post( $log_content );

        exit;
    }

    public function kp_add_meta_boxes(){
        add_meta_box(
            'kp-metabox-payment-id',
            __( 'Kueski Information', 'kueski-gateway' ),
            array($this, 'metabox_payment_id'),
            'shop_order',
            'side',
            'default'
        );
    }

    public function metabox_payment_id($post){
        $order_id = $post->ID;
        $order = wc_get_order($order_id);

        if(!$order){
            echo wp_kses_post('<p>Error al obtener la orden</p>');
            return;
        }
        $payment_title = $order->get_payment_method();
        if( $payment_title != 'kueski-gateway' ){
            echo wp_kses_post(__('Orden completada con otro método de pago', 'kueski-gateway'));
            return;
        }
        $payment_id = $order->get_meta('kp_payment_id');
        echo wp_kses_post( '<p><strong>'.__( 'Kueski Transaction ID', 'kueski-gateway' ).'</strong></p>' );
        echo wp_kses_post( $payment_id );
    }

    public function directory_includes_nowrite(){
        return $this->directory_nowrite( 'includes' );
    }

    public function directory_logs_nowrite(){
        return $this->directory_nowrite( 'logs' );
    }

    public function directory_nowrite( $name ) {
        echo sprintf( '<div class="error"><p><strong>' . 'El directorio <code>/wp-content/plugins/kueski-gateway/%s</code> del modulo Kueski no es escribible, cambielo a chmod 777.' . '</strong></p></div>', esc_html($name) );
    }
}
