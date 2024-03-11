<?php
// include_once( dirname( __FILE__ ) . '/kueskilib.php' );
// include_once( dirname( __FILE__ ) . '/class-wc-kueski-gateway.php' );

function kueski_register_endpoint(){
    register_rest_route('kueski/v1', '/monitoring', array(
        'methods' => 'GET',
        'callback' => 'kueski_monitoring_handler'
    ));
}

add_action('rest_api_init', 'kueski_register_endpoint');

function kueski_monitoring_handler( $data ){

    $instance = WC_Kueski_Gateway::get_instance();
    $api = $instance->get_api_instance();

    $headers = kueskiGetAllHeaders();
    if (!isset($headers['Kueski-Authorization']) || empty($headers['Kueski-Authorization'])) {
        return kueski_monitoring_response(403);
    }

    try {
        $me = $api->isApiKeyValid();
        WC_Kueski_Gateway::debug('Result verifyKueski: '.WC_Kueski_Gateway::pL($me, true));
        if (!isset($me['status'])) {
            return kueski_monitoring_response(503);
        }

        if($me['status'] != 'success'){
            return kueski_monitoring_response(401);
        }

    }  catch (Exception $e) {
        return kueski_monitoring_response(503);
    }
    
    return kueski_monitoring_response(200);
}

function kueski_monitoring_response( $code ){
    switch ($code) {
        case 200:
            $status = 'success';
            $message = 'Service Up';
            break;
        case 401:
            $status = 'error';
            $message = 'Invalid Api Credentials';
            break;
        case 403:
            $status = 'error';
            $message = 'Unauthorized';
            break;
        case 503:
        default:
            $status = 'error';
            $message = 'Service Unavailable';
            break;
    }

    return new WP_REST_Response( array('status' => $status, 'message' => $message), $code );
}
