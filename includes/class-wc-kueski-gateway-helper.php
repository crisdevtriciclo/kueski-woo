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
        if( empty($message) ){
            return;
        }

        self::load_file_system();
        global $wp_filesystem;

        $path = dirname(__DIR__);
        self::check_log_dirs($path);
        

        $now = new DateTime('now', new DateTimeZone('America/Mexico_City'));
        $dir_path = $path.'/logs/'.$now->format('Y-m');
        $file_name = 'log-' . $now->format('Y-m-d');
        $extension = '.log';
        $file_path = $dir_path . '/' .$file_name.$extension;

        $current_content = self::create_file($dir_path, $file_name, $extension);
        
        $header = "\n----- " . $now->format('Y-m-d H:i:s') . " -----\n";
        $new_content = $header . $message . "\n";
        $updated_content = $current_content . $new_content;
        $wp_filesystem->put_contents( $file_path, $updated_content, FS_CHMOD_FILE );

        return;
    }

    static private function load_file_system(){
        if( ! function_exists('WP_Filesystem') ){
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        $credentials = request_filesystem_credentials( site_url() );
        if( ! WP_Filesystem( $credentials ) ){
            echo 'Error al cargar credenciales';
            exit;
        }
    }

    static private function check_log_dirs($path)
    {
        global $wp_filesystem;
        $now = new DateTime('now', new DateTimeZone('America/Mexico_City'));

        if (! $wp_filesystem->is_dir($path . '/logs')) {
            $wp_filesystem->mkdir($path . '/logs', FS_CHMOD_DIR);
        }

        if (! $wp_filesystem->is_dir($path . '/logs/' . $now->format('Y-m'))) {
            $wp_filesystem->mkdir($path . '/logs/' . $now->format('Y-m'));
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

    static public function create_file($dir_path, $file_name, $extension){
        global $wp_filesystem;
        $max_number = 0;
        $current_content = '';
        
        $file_path = $dir_path . '/' .$file_name.$extension;
        
        // if does not exists, create it
        if( $wp_filesystem->exists( $file_path ) ){
            
            $file_size = $wp_filesystem->size( $file_path );
            $file_size_mb = $file_size / (1024*1024);
            // Is larger than 5mb
            if( round($file_size_mb, 2) >= 5 ){
                $files = $wp_filesystem->dirlist( $dir_path );
                $max_number = 0;
                foreach($files as $file){
                    if( strpos($file['name'], $file_name) !== false){
                        $max_number++;
                    }
                }
                $new_file_name = $file_name . '_' . $max_number . $extension;
                $new_file_path = $dir_path.'/'.$new_file_name;
                $wp_filesystem->move($file_path, $new_file_path);
            }else{
                $current_content = $wp_filesystem->get_contents( $file_path );
            }
        }
        
        return $current_content;

    }

    static public function wp_version_6_or_higher(){
        $wp_version = get_bloginfo('version');
        return version_compare($wp_version, '6.0', '>=');
    }
}
