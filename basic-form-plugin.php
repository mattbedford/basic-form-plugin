<?php
/**
 * Plugin Name: Basic form plugin
 * Description: Simple form plugin that collects data, sends via email and then stores in mailchimp
 * Author: Matt Bedford
 * Author Uri: https://mattbedford.com
 * Version: 2.3.0
 *
 */


if (file_exists(__DIR__ . '/vendor/autoload.php')) {
	require_once __DIR__ . '/vendor/autoload.php';
}


class BasicFormPlugin {

	public function __construct()
	{
		require_once plugin_dir_path(__FILE__) . 'Src/SendToMailchimp.php';
		require_once plugin_dir_path( __FILE__ ) . 'Src/FormShortcode.php';

		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	public function enqueue_assets() {
		wp_enqueue_style(
			'basic-form-css',
			plugin_dir_url( __FILE__ ) . 'assets/form-style.css',
			[],
			'1.0'
		);
	}

}

add_action('init', static function() {
	new BasicFormPlugin();
	new BasicForm\Src\FormShortcode();
});

