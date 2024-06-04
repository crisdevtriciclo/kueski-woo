<?php

use WpOrg\Requests\Requests;

class WC_Kueski_Gateway_Api
{
    const URL_PRODUCTION = "https://woocommerce-middleware-go.production-pay.kueski.com/";
    const URL_SANDBOX = "https://woocommerce-middleware-go.staging-pay.kueski.codes/";

    private $settings;
    private $cache_metadata = array();

    public function __construct($settings)
    {
        if(WC_Kueski_Gateway_Helper::wp_version_6_or_higher()){
            if (!class_exists('WpOrg\Requests\Requests')) {
                require_once ABSPATH . WPINC . '/class-requests.php';
            }
        }else{
            if (!class_exists('Requests')) {
                require_once ABSPATH . WPINC . '/class-requests.php';
            }
        }
        
        $this->settings = $settings;
    }

    public function is_api_key_valid($force_reload = false)
    {
        $merchant_data = $this->get_merchant_data($force_reload);
        if (!$merchant_data) {
            return false;
        }

        $status =  (isset($merchant_data['status']))
            ? $merchant_data['status']
            : false;

        if ($status != 'success') {
            return false;
        }

        return true;
    }

    public function getUrl()
    {

        if ($this->settings['is_sandbox'] == true) {
            return self::URL_SANDBOX;
        } else {
            return self::URL_PRODUCTION;
        }
    }

    public function validate_keys()
    {
        $ch = curl_init();
        $url = $this->getUrl() . "api/v1/merchant/validate-keys?api_key=" . $this->settings['client_id'];

        $kp_identifier = $this->getKpIdentifier();
        $header = array(
            "kp-identifier: {$kp_identifier}",
        );

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 0);
        curl_setopt($ch, CURLOPT_TIMEOUT, 0);
        $result = curl_exec($ch);
        
        curl_close($ch);

        if (!$result) {
            return false;
        }

        return json_decode($result, true);
    }

    public function wp_validate_keys(){
        $base_url = $this->getUrl() . "api/v1/merchant/validate-keys?api_key=" . $this->settings['client_id'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        $kp_identifier = $this->getKpIdentifier();

        $headers = array(
                'kp-identifier' => $kp_identifier,
                // 'Cache-Control' => 'no-cache',
                'Content-Type' => 'application/json',
                'Connection' => 'keep-alive',
                'User-Agent' => $user_agent
        );

        $options = array(
            'timeout' => 120,
            'connect_timeout' => 0,
            'follow_redirects' => true,
            'max_redirects' => 10,
        );

        try{
            $response = Requests::get($base_url, $headers, $options);
            if( $response->status_code == 200 ){
                return json_decode($response->body, true);
            }else{
                return false;
            }
        } catch (Exception $e){
            echo 'Error: '. $e->getMessage();
            return false;
        }

        return false;
    }

    public function wp_create_order($arr_order){
        $url = $this->getUrl() . "api/v1/order/create";
        $source = WC_Kueski_Gateway_Helper::is_mobile() ? 'mobile' : 'web';
        $post = wp_json_encode($arr_order);

        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        $headers = array(
            'Authorization' => 'Bearer ' . $this->settings['client_id'],
            'Content-Length' => strlen($post),
            'Content-Type' => 'application/json',
            'Connection' => 'keep-alive',
            'User-Agent' => $user_agent,
            'kp-identifier' => $this->getKpIdentifier(),
            'kp-name' => $this->settings['kp_name'],
            'kp-version' => $this->settings['kp_version'],
            'kp-source' => $source,
            'kp-trigger' => 'rendered_button',
            'kp-wp-version' => get_bloginfo('version'),
            'kp-wc-version' => $this->getWcVersion(),
            'kp-php-version' => PHP_VERSION
        );

        $options = array(
            'timeout' => 120,
            'connect_timeout' => 0,
            'follow_redirects' => true,
            'max_redirects' => 10,
        );

        WC_Kueski_Gateway_Helper::debug(
                        "createOrder RAW[".$url . "]:\n\n".
                        WC_Kueski_Gateway_Helper::serialize($headers).
                        "\n\n$post\n"
                        );

        try {
            $response = Requests::post($url, $headers, $post, $options);

            WC_Kueski_Gateway_Helper::debug("createOrder RAW RESPONSE:\n\n".$response->body);
            $status_code = $response->status_code;
            return json_decode( $response->body );            
        } catch ( Exception $e) {
            $error_msg = $e->getMessage();
            WC_Kueski_Gateway_Helper::error("Curl CreateOrder: " . $error_msg);
            $result = (object) array(
                'status' => 'fail',
                'message' => $error_msg
            );
            return $result;
        }

        $result = (object) array(
            'status' => 'fail',
            'message' => 'Error inesperado'
        );
    }

    public function createOrder($arr_order) {
        
		$ch = curl_init();

		$post = json_encode($arr_order);
		$header = array();

        $source = WC_Kueski_Gateway_Helper::is_mobile() ? 'mobile' : 'web';

        $url = $this->getUrl() . "api/v1/order/create";
        
		$header[] = "Authorization: Bearer " . $this->settings['client_id'];
		$header[] = 'Content-Length: ' . strlen($post);
		$header[] = 'Content-Type: application/json';
		$header[] = 'kp-name: ' . $this->settings['kp_name'];
		$header[] = 'kp-version: ' . $this->settings['kp_version'];
		$header[] = 'kp-source: ' . $source;
		$header[] = 'kp-trigger: ' . 'rendered_button';
        $header[] = 'kp-wp-version: ' . get_bloginfo('version');
        $header[] = 'kp-wc-version: ' . $this->getWcVersion();
        $header[] = 'kp-php-version: ' . PHP_VERSION;
        $header[] = 'kp-identifier: ' . $this->getKpIdentifier();
        
		curl_setopt($ch, CURLOPT_URL, $url);
        // curl_setopt($ch, CURLOPT_FAILONERROR, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $post);

		WC_Kueski_Gateway_Helper::debug("createOrder RAW[".$url . "]:\n\n".implode("\n", $header)."\n\n$post\n\n");
		$result = curl_exec($ch);
		WC_Kueski_Gateway_Helper::debug("createOrder RAW RESPONSE:\n\n".$result);

        if (curl_errno($ch)) {
            $error_msg = curl_error($ch);
            WC_Kueski_Gateway_Helper::error("Curl CreateOrder: " . $error_msg);
            $result = (object) array(
                'status' => 'fail',
                'message' => $error_msg
            );

            return $result;
        }

        curl_close($ch);
        
        return json_decode($result);
	}

    public function wp_orders_sync($order_ids){
        $url = $this->getUrl() . 'api/v1/orders-sync';
        $api_key = $this->settings['client_id'];

        $fields = array('order_ids' => $order_ids);
        $post = json_encode($fields);

        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        $headers = array(
            'Authorization' => 'Bearer ' . $this->settings['client_id'],
            'Content-Type' => 'application/json',
            'Connection' => 'keep-alive',
            'User-Agent' => $user_agent,
            'kp-identifier' => $this->getKpIdentifier(),
        );

        $options = array(
            'timeout' => 120,
            'connect_timeout' => 0,
            'follow_redirects' => true,
            'max_redirects' => 10,
        );

        try {
            $response = Requests::post($url, $headers, $post, $options);
            return json_decode( $response->body, true );            
        } catch ( Exception $e) {
            $error_msg = $e->getMessage();
            WC_Kueski_Gateway_Helper::error("Request OrderSync: " . $error_msg);
            $result = array(
                'status' => 'fail',
                'message' => $error_msg
            );
            return $result;
        }
    }

    public function ordersSync($order_ids){
        $url = $this->getUrl() . 'api/v1/orders-sync';
        $api_key = $this->settings['client_id'];

        $fields = array('order_ids' => $order_ids);
        $post = json_encode($fields);

        $kp_identifier = $this->getKpIdentifier();
        $header = array(
            "Authorization: Bearer {$api_key}",
            'Content-Type: application/json',
            "kp-identifier: {$kp_identifier}",
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
        $result = curl_exec($ch);

        if (curl_errno($ch)) {
            WC_Kueski_Gateway_Helper::debug("Error Sync Orders " . curl_error($ch));
            curl_close($ch);
            return false;
        }

        curl_close($ch);
        $result = json_decode($result, true);
        return $result;
    }

    public function get_merchant_data($force_reload = false)
    {
        if (
            empty($this->settings['client_id'])
            || empty($this->settings['client_secret'])
        ) {
            return false;
        }
        $response = array();
        $client_id = $this->settings['client_id'];
        $client_secret = $this->settings['client_secret'];

        $cache_id = 'mp_me_' . md5($client_id . '-' . $client_secret);

        if (!$force_reload) {
            //Check for valid cache data
            $metadata = $this->get_metadata(0, $cache_id);
            if (isset($metadata['status'])) {
                if (time() - $metadata['time'] < 10) {
                    return $metadata;
                }
            }
        }

        try {
            $response = $this->wp_validate_keys();
            $response['time'] = time();
            $this->set_metadata(0, $cache_id, $response);
        } catch (Exception $e) {
            return false;
        }

        return $response;
    }

    public function getKpIdentifier(){
        $date = new DateTime();
        $year = $date->format('y');
        $month = $date->format('m');
        $seed = rand(1,100);
        $id = (int)$month * $seed;
        $identifier = 'KPWP'.$year.$month.'-'.$id;
        
        return $identifier;
    }

    public function getWcVersion(){
        if( ! function_exists('get_plugins') ){
            include_once(ABSPATH.'wp-admin/includes/plugin.php');
        }

        $all_plugins = get_plugins();
        if( isset( $all_plugins['woocommerce/woocommerce.php'] ) ){
            $wc_version = $all_plugins['woocommerce/woocommerce.php']['Version'];
        }else{
            $wc_version = '1.0';
        }

        return $wc_version;
    }


    public function check_database()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'woo_kueski';
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            $charset_collate = $wpdb->get_charset_collate();
            $sql = "CREATE TABLE $table_name (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `order_id` bigint NOT NULL,
                `key` varchar(255) NOT NULL,
                `data` longtext NOT NULL,
                PRIMARY KEY  (`id`),
                INDEX (`order_id`),
                INDEX (`key`)
            ) $charset_collate;";

            require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
            dbDelta($sql);
        }
    }

    public function set_metadata($order_id, $key, $value)
    {
        global $wpdb;
        $this->cache_metadata[$order_id . '-' . $key] = $value;
        $table_name = $wpdb->prefix . 'woo_kueski';
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT `id` FROM
					$table_name
				WHERE
						`order_id` = %d
					AND
						`key` = '%s'
				LIMIT 1",
            (int) $order_id,
            $key
        ));
        if ($exists) {
            $result = $wpdb->update(
                $table_name,
                array(
                    'data' => serialize($value),
                ),
                array(
                    'order_id' => $order_id,
                    'key' => $key,
                ),
                array('%s'),
                array('%d', '%s')
            );
        } else {
            $result = $wpdb->insert(
                $table_name,
                array(
                    'order_id' => $order_id,
                    'key' => $key,
                    'data' => serialize($value),
                ),
                array('%d', '%s', '%s')
            );

            var_dump($value);
        }
        WC_Kueski_Gateway_Helper::debug(
            "set_metadata [order:$order_id]: [$key]=>" .
                WC_Kueski_Gateway_Helper::serialize($value, true) .
                'Result: ' . WC_Kueski_Gateway_Helper::serialize($result, true)
        );

        return $result;
    }

    public function get_metadata($order_id, $key)
    {
        global $wpdb;
        if (isset($this->cache_metadata[$order_id . '-' . $key])) {
            return $this->cache_metadata[$order_id . '-' . $key];
        }
        $table_name = $wpdb->prefix . 'woo_kueski';
        $data = $wpdb->get_var($wpdb->prepare(
            "SELECT `data` FROM
                $table_name
            WHERE
                    `order_id` = %d
                AND
                    `key` = '%s'
            LIMIT 1",
            (int) $order_id,
            $key
        ));

        WC_Kueski_Gateway_Helper::debug(
            "get_metadata [order:$order_id]: [$key]=>" .
                'Result: ' . WC_Kueski_Gateway_Helper::serialize($data, true)
        );
        $this->cache_metadata[$order_id . '-' . $key] = $data ? unserialize($data) : false;
        return $this->cache_metadata[$order_id . '-' . $key];
    }
}
