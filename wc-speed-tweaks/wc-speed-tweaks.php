<?php
/**
 * Plugin Name: WooCommerce Speed Tweaks
 * Description: Dequeue heavy WooCommerce assets where they aren't needed. Options include disabling cart fragments off cart/checkout, Select2 off non-checkout, password meter off non-checkout, and WooCommerce Blocks styles off non-WC pages.
 * Version: 1.0.0
 * Author: Muhammad Ahmed
 * License: GPL-2.0-or-later
 * Text Domain: wc-speed-tweaks
 * Requires Plugins: woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'WCSpeedTweaks' ) ) :

final class WCSpeedTweaks {
    const OPTION_KEY = 'wcspeed_options';

    public static function instance() {
        static $inst = null;
        if ( null === $inst ) { $inst = new self(); }
        return $inst;
    }

    private function __construct() {
        add_action( 'admin_init',  [ $this, 'register_settings' ] );
        add_action( 'admin_menu',  [ $this, 'add_settings_page' ] );
        add_filter( 'plugin_action_links_' . plugin_basename(__FILE__), [ $this, 'settings_link' ] );

        add_action( 'wp_enqueue_scripts', [ $this, 'maybe_dequeue_assets' ], 100 );
    }

    public static function defaults() {
        return [
            'disable_fragments_non_wc'   => 1,
            'dequeue_select2_non_checkout'=> 1,
            'disable_pwd_meter_non_checkout' => 1,
            'dequeue_blocks_styles_non_wc'   => 1,
        ];
    }

    public function options() {
        $opts = get_option( self::OPTION_KEY, [] );
        return wp_parse_args( $opts, self::defaults() );
    }

    public function register_settings() {
        register_setting( self::OPTION_KEY, self::OPTION_KEY, [ $this, 'sanitize' ] );

        add_settings_section( 'wcs_tweaks', __( 'WooCommerce Speed Tweaks', 'wc-speed-tweaks' ), function(){
            echo '<p>'.esc_html__( 'Toggle safe asset dequeues. Use carefully if your theme relies on these assets globally (e.g., cart icon counters).', 'wc-speed-tweaks' ).'</p>';
        }, self::OPTION_KEY );

        $fields = [
            'disable_fragments_non_wc' => __( 'Disable cart fragments outside cart/checkout', 'wc-speed-tweaks' ),
            'dequeue_select2_non_checkout' => __( 'Dequeue Select2 on non-checkout pages', 'wc-speed-tweaks' ),
            'disable_pwd_meter_non_checkout' => __( 'Disable password strength meter on non-checkout/account', 'wc-speed-tweaks' ),
            'dequeue_blocks_styles_non_wc' => __( 'Dequeue WooCommerce Blocks styles on non-WC pages', 'wc-speed-tweaks' ),
        ];
        foreach ( $fields as $key => $label ) {
            add_settings_field( $key, $label, function() use ( $key ){
                $o = $this->options();
                printf( '<label><input type="checkbox" name="%1$s[%2$s]" %3$s></label>',
                    esc_attr( self::OPTION_KEY ),
                    esc_attr( $key ),
                    checked( ! empty( $o[ $key ] ), true, false )
                );
            }, self::OPTION_KEY, 'wcs_tweaks' );
        }
    }

    public function sanitize( $input ) {
        $out = self::defaults();
        foreach ( array_keys( self::defaults() ) as $k ) {
            $out[ $k ] = ! empty( $input[ $k ] ) ? 1 : 0;
        }
        return $out;
    }

    public function add_settings_page() {
        add_submenu_page(
            'woocommerce',
            __( 'Speed Tweaks', 'wc-speed-tweaks' ),
            __( 'Speed Tweaks', 'wc-speed-tweaks' ),
            'manage_woocommerce',
            self::OPTION_KEY,
            [ $this, 'render_settings_page' ]
        );
    }

    public function settings_link( $links ) {
        $url = admin_url( 'admin.php?page=' . self::OPTION_KEY );
        $links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'wc-speed-tweaks' ) . '</a>';
        return $links;
    }

    private function is_wc_page_like() {
        return function_exists('is_woocommerce') && ( is_cart() || is_checkout() || is_account_page() || is_woocommerce() );
    }

    public function maybe_dequeue_assets() {
        if ( ! class_exists( 'WooCommerce' ) ) return;

        $o = $this->options();

        // 1) Cart fragments off non-cart/checkout
        if ( ! $this->is_wc_page_like() && ! is_admin() && ! is_customize_preview() ) {
            if ( ! empty( $o['disable_fragments_non_wc'] ) ) {
                wp_dequeue_script( 'wc-cart-fragments' );
                wp_deregister_script( 'wc-cart-fragments' );
            }
        }

        // 2) Select2 (selectWoo) off non-checkout
        if ( ! is_checkout() && ! is_admin() ) {
            if ( ! empty( $o['dequeue_select2_non_checkout'] ) ) {
                wp_dequeue_script( 'selectWoo' );
                wp_deregister_script( 'selectWoo' );
                wp_dequeue_style( 'select2' );
                wp_deregister_style( 'select2' );
                wp_dequeue_style( 'selectWoo' );
                wp_deregister_style( 'selectWoo' );
            }
        }

        // 3) Password strength meter off non-checkout/account
        if ( ! is_checkout() && ! is_account_page() && ! is_admin() ) {
            if ( ! empty( $o['disable_pwd_meter_non_checkout'] ) ) {
                wp_dequeue_script( 'wc-password-strength-meter' );
                wp_deregister_script( 'wc-password-strength-meter' );
                wp_dequeue_script( 'zxcvbn-async' );
                wp_deregister_script( 'zxcvbn-async' );
                wp_dequeue_script( 'zxcvbn' );
                wp_deregister_script( 'zxcvbn' );
            }
        }

        // 4) WooCommerce Blocks styles off non-WC pages
        if ( ! $this->is_wc_page_like() && ! is_admin() ) {
            if ( ! empty( $o['dequeue_blocks_styles_non_wc'] ) ) {
                wp_dequeue_style( 'wc-blocks-style' );
                wp_deregister_style( 'wc-blocks-style' );
                wp_dequeue_style( 'wc-blocks-vendors-style' );
                wp_deregister_style( 'wc-blocks-vendors-style' );
                wp_dequeue_style( 'woocommerce-blocktheme' );
                wp_deregister_style( 'woocommerce-blocktheme' );
            }
        }
    }

    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'WooCommerce Speed Tweaks', 'wc-speed-tweaks' ); ?></h1>
            <form action="options.php" method="post">
                <?php
                    settings_fields( self::OPTION_KEY );
                    do_settings_sections( self::OPTION_KEY );
                    submit_button();
                ?>
            </form>
            <p class="description">
                <?php esc_html_e( 'Heads up: disabling cart fragments can stop auto-updating cart counters in the header. Keep it enabled on themes that rely on it.', 'wc-speed-tweaks' ); ?>
            </p>
        </div>
        <?php
    }
}

endif;

WCSpeedTweaks::instance();
