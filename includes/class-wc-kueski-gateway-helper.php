<?php

class WC_Kueski_Gateway_Helper
{

    public function __construct()
    {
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

    static public function serialize( &$data, $return_log = false){
        return print_r($data, $return_log);
    }
}
