<?php

class WC_Kueski_Gateway_CronManager
{
    private $plugin_name;
    private $plugin_version;
    private $settings;
    private $api;

    public function __construct($plugin_name, $version, $settings)
    {
        $this->plugin_name = $plugin_name;
        $this->plugin_version = $version;
        $this->settings = $settings->get_settings();
        $this->api = new WC_Kueski_Gateway_Api($this->settings);
    }

    public function addIntervals( $schedules ){
        $schedules['every_kueski_delete_logs'] = array(
            'interval' => 60,
            'display'  => __( 'Once Every 1min' ),
        );
        return $schedules;
    }
    
    public function ordersSync(){
        WC_Kueski_Gateway_Helper::debug('Order sync');
        $args = array(
            'payment_method' => 'kueski-gateway',
            'status' => 'pending',
            // 'status' => 'wait-kueski-payment',
            'limit' => 3,
        );
        $orders = wc_get_orders( $args );
        if( count( $orders ) == 0){
            return;
        }

        $payments = array();
        $order_collection = array();

        foreach ($orders as $order) {
            $order_id  = $order->get_id();
            // $order_payment = $order->get_payment_method();
            // $order_status  = $order->get_status();
            $payment_id = $order->get_meta('kp_payment_id');
            if($payment_id!=''){
                array_push($payments, $payment_id);
            }
            $order_collection[$order_id] = $payment_id;
        }

        $payment_ids = implode(',', $payments);

        $response = $this->api->ordersSync($payment_ids);

        if($response['status'] == 'success')
        {
            $payment_status = $response['data'];
            foreach ($orders as $order) {
                $order_id  = $order->get_id();
                $payment_id = $order_collection[$order_id];
                $status = $payment_status[$payment_id];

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
                    $order->add_order_note( __( 'Kueski: Payment approved.', 'kueski-gateway' ) );
                    $order->payment_complete();
                }else{
                    if( $new_status != '' ){
                        $payment_title = $order->get_payment_method();
                        if( $payment_title == 'kueski-gateway' ){
                            $order->update_status( $new_status, __( 'Kueski: Transacción cancelada.', 'kueski-gateway' ) );
                            wc_add_notice(__('Tu pedido ha sido cancelado.', 'text-domain'));
                        }
                    }
                }
            }

        }

    }

    public function removeOldLogs(){
        // Load WP_Filesystem
        if( ! function_exists('wp_handle_upload') ){
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
        }
        WP_Filesystem();
        global $wp_filesystem;
        if( empty( $wp_filesystem ) ){
            require_once( ABSPATH . 'wp-admin/includes/file.php' );
            WP_Filesystem();
        }

        $now = new DateTime('now', new DateTimeZone('America/Mexico_City'));
        $past = clone $now;
        $past->modify('-10 days');

        $file_path = dirname(__FILE__) . '/../logs/';
        $file_path .= $past->format('Y-m');
        $file_path .= '/log-'.$past->format('Y-m-d').'.log';

        if( $wp_filesystem->exists( $file_path )){
            $wp_filesystem->delete( $file_path );
        }

        return true;
    }
    
    public function activate(){

    }

    public function deactivate(){

    }
}