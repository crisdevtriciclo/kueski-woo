<?php

/**
 * Define the internationalization functionality
 *
 * Loads and defines the internationalization files for this plugin
 * so that it is ready for translation.
 **/

class WC_Kueski_Gateway_i18n
{

    protected $locale;
    public function __construct()
    {
        $this->locale = apply_filters('plugin_locale', get_locale(), 'woocommerce-kueski');
    }
    /**
     * Load the plugin text domain for translation.
     */
    public function load_plugin_textdomain()
    {

        load_textdomain(
            'woocommerce-kueski',
            dirname(plugin_basename(__FILE__)) . '/languages/woocommerce-kueski-' . $this->locale . '.mo'
        );

        load_plugin_textdomain(
            'woocommerce-kueski',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages/'
        );
    }

    public function copy_plugin_locale_files()
    {

        if (
            !file_exists(trailingslashit(WP_LANG_DIR) . 'plugins/woocommerce-kueski-' . $this->locale . '.mo') &&
            file_exists(dirname(plugin_basename(__FILE__)) . '/languages/woocommerce-kueski-' . $this->locale . '.mo')
        ) {
            @copy(
                dirname(plugin_basename(__FILE__)) . '/languages/woocommerce-kueski-' . $this->locale . '.mo',
                trailingslashit(WP_LANG_DIR) . 'plugins/woocommerce-kueski-' . $this->locale . '.mo'
            );
            @copy(
                dirname(plugin_basename(__FILE__)) . '/languages/woocommerce-kueski-' . $this->locale . '.po',
                trailingslashit(WP_LANG_DIR) . 'plugins/woocommerce-kueski-' . $this->locale . '.po'
            );
        }
    }
}
