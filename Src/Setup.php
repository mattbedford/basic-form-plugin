<?php

namespace BasicForm;

class Setup {

	public function __construct()
	{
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