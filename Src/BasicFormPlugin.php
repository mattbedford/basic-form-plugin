<?php

namespace BasicForm\Src;
class BasicFormPlugin {

	public function __construct()
	{
		require_once plugin_dir_path(__DIR__) . 'SendToMailchimp.php';
		require_once plugin_dir_path( __DIR__ ) . 'FormShortcode.php';

		\add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );
	}

	public function enqueue_assets(): void
	{
		\wp_enqueue_style(
			'basic-form-css',
			plugin_dir_url( __DIR__ ) . '../assets/form-style.css',
			[],
			'1.0'
		);
	}

}