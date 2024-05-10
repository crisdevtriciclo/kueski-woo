<?php

class WC_Kueski_Gateway_Helper
{

    public function __construct()
    {
    }

    static public function error($message){
        $message = 'Error: ' . $message;
        self::debug($message);
    }

    static public function debug($message)
    {

        if (!empty($message)) {
            $path = dirname(__FILE__) . '/..';
            self::check_log_dirs($path);

            $fp = @fopen($path . '/logs/' . date('Y-m') . '/log-' . date('Y-m-d') . '.log', 'a');

            @fwrite($fp, "\n----- " . date('Y-m-d H:i:s') . " -----\n");
            @fwrite($fp, $message);
            @fclose($fp);
        }
    }

    static private function check_log_dirs($path)
    {
        if (!@is_dir($path . '/logs')) {
            @mkdir($path . '/logs');
        }

        if (!@is_dir($path . '/logs/' . date('Y-m'))) {
            @mkdir($path . '/logs/' . date('Y-m'));
        }
    }
    
    static public function serialize( &$data, $return_log = true){
        return print_r($data, $return_log);
    }

    static public function is_mobile(){
        if ( function_exists('wp_is_mobile') ) {
            return wp_is_mobile();
        }
        if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
            $is_mobile = false;
        } elseif ( strpos( $_SERVER['HTTP_USER_AGENT'], 'Mobile' ) !== false // many mobile devices (all iPhone, iPad, etc.)
            || strpos( $_SERVER['HTTP_USER_AGENT'], 'Android' ) !== false
            || strpos( $_SERVER['HTTP_USER_AGENT'], 'Silk/' ) !== false
            || strpos( $_SERVER['HTTP_USER_AGENT'], 'Kindle' ) !== false
            || strpos( $_SERVER['HTTP_USER_AGENT'], 'BlackBerry' ) !== false
            || strpos( $_SERVER['HTTP_USER_AGENT'], 'Opera Mini' ) !== false
            || strpos( $_SERVER['HTTP_USER_AGENT'], 'Opera Mobi' ) !== false ) {
                $is_mobile = true;
        } else {
            $is_mobile = false;
        }

        return $is_mobile;
    }
}
