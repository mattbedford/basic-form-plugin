<?php
/**
 * Plugin Name: Basic form plugin
 * Description: Simple form plugin that collects data, sends via email and then stores in mailchimp
 * Author: Matt Bedford
 * Author Uri: https://mattbedford.com
 * Version: 3.0.0
 *
 */


if (file_exists(__DIR__ . '/vendor/autoload.php')) {
	require_once __DIR__ . '/vendor/autoload.php';
}

use BasicForm\Setup;
use BasicForm\FormShortcode;
use BasicForm\Admin\AdminPage;
use BasicForm\Admin\FormConfig;



add_action('init', static function() {
	new Setup();
	new FormShortcode();
	AdminPage::init();
	FormConfig::maybe_show_admin_warning();
});

