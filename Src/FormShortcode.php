<?php

namespace BasicForm\Src;

use BasicForm\Src\SendToMailchimp;
use BasicForm\Admin\FormConfig;

class FormShortcode {

	private string $recaptcha_secret = '';
	private string $recaptcha_site_key = '';

	/** @var array */


	public function __construct() {
		// Handle form submissions via admin-post.php
		add_action('admin_post_nopriv_basic_form_submit', [$this, 'handle_submission']);
		add_action('admin_post_basic_form_submit',       [$this, 'handle_submission']);
		add_shortcode('basic_form', [$this, 'render_form']);
	}

	public function render_form(): string
	{

		if (!FormConfig::is_ready()) {
			FormConfig::maybe_show_admin_warning();
			return '<p>Form is not available. Please contact the site administrator.</p>';
		}

		$this->recaptcha_secret = FormConfig::recaptcha_secret();
		$this->recaptcha_site_key = FormConfig::recaptcha_site();

		$fields = [
			'name'     => isset($_POST['name'])     ? sanitize_text_field($_POST['name'])     : '',
			'surname'  => isset($_POST['surname'])  ? sanitize_text_field($_POST['surname'])  : '',
			'email'    => isset($_POST['email'])    ? sanitize_email($_POST['email'])          : '',
			'postcode' => isset($_POST['postcode']) ? sanitize_text_field($_POST['postcode']) : '',
		];

		$msg = '';
		if (!empty($_GET['form_submitted']) && $_GET['form_submitted'] === '1') {
			$msg = '<div class="basic-form-msg success">Thanks! We received your submission.</div>';
		} elseif (!empty($this->errors)) {
			$msg = '<div class="basic-form-msg error">' . esc_html(implode(' ', $this->errors)) . '</div>';
		}

		$siteKey   = esc_attr($this->recaptcha_site_key);
		$nonce     = wp_nonce_field('basic_form_submit', 'basic_form_nonce', true, false);
		$actionUrl = esc_url(admin_url('admin-post.php'));
		$redirect  = esc_url(get_permalink()); // where to go back after processing

		$name     = esc_attr($fields['name']);
		$surname  = esc_attr($fields['surname']);
		$email    = esc_attr($fields['email']);
		$postcode = esc_attr($fields['postcode']);

		return <<<HTML
        {$msg}
        <form class="basic-form-wrapper" method="post" action="{$actionUrl}">
            {$nonce}
            <input type="hidden" name="action" value="basic_form_submit">
            <input type="hidden" name="redirect_to" value="{$redirect}">

            <p><input type="text"  name="name"     value="{$name}"     placeholder="Name" required></p>
            <p><input type="text"  name="surname"  value="{$surname}"  placeholder="Surname" required></p>
            <p><input type="email" name="email"    value="{$email}"    placeholder="Email" required></p>
            <p><input type="text"  name="postcode" value="{$postcode}" placeholder="Postcode"></p>

            <div class="g-recaptcha" data-sitekey="{$siteKey}" style="margin-bottom:12px;"></div>

            <p><button type="submit" name="basic_form_submit">Submit</button></p>
        </form>
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
        HTML;
	}

	public function handle_submission(): void
	{
		if (!isset($_POST['basic_form_nonce']) || !wp_verify_nonce($_POST['basic_form_nonce'], 'basic_form_submit')) {
			$this->fail_and_redirect('Security check failed.');
		}

		// reCAPTCHA v2 checkbox
		$token = isset($_POST['g-recaptcha-response']) ? sanitize_text_field($_POST['g-recaptcha-response']) : '';
		if (!$this->verify_recaptcha($token)) {
			$this->fail_and_redirect('reCAPTCHA failed. Please tick the "I am not a robot" box.');
		}

		$data = [
			'name'     => isset($_POST['name'])     ? sanitize_text_field($_POST['name'])     : '',
			'surname'  => isset($_POST['surname'])  ? sanitize_text_field($_POST['surname'])  : '',
			'email'    => isset($_POST['email'])    ? sanitize_email($_POST['email'])          : '',
			'postcode' => isset($_POST['postcode']) ? sanitize_text_field($_POST['postcode']) : '',
		];

		$referer = wp_get_referer() ?: home_url( '/' );
		$notify_emails = FormConfig::notify_emails();
		if( is_array($notify_emails) ) $notify_emails = implode(',', $notify_emails);
		wp_mail(
			$notify_emails,
			'New Form Submission',
			"New form submission from website.\nName: {$data['name']}\nSurname: {$data['surname']}\nEmail: {$data['email']}\nPostcode: {$data['postcode']}"
		);

		if (FormConfig::sync_to_mailchimp()) {
			new SendToMailchimp( $data );
		}
		if(FormConfig::should_redirect()) {
			$url = (string) FormConfig::redirect_url();
			wp_safe_redirect($url);
			exit;
		}

		// All OK, let's return to avoid form-already-submitted errors
		// Redirect back with success flag
		$back = $this->redirect_target();
		wp_safe_redirect(add_query_arg('form_submitted', '1', $back));
		exit;
	}

	private function verify_recaptcha( string $token ): bool {
		if ( $this->recaptcha_secret === '' || $this->recaptcha_site_key === '' ) {
			return false;
		}
		if ( $token === '' ) {
			return false;
		}

		$response = wp_remote_post( 'https://www.google.com/recaptcha/api/siteverify', [
			'timeout' => 10,
			'body'    => [
				'secret'   => $this->recaptcha_secret,
				'response' => $token,
				'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
			],
		] );

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		return is_array( $body ) && ! empty( $body['success'] );
	}

	private function fail_and_redirect(string $message): void
	{

		$back = $this->redirect_target();
		wp_safe_redirect(add_query_arg('form_submitted', '0', $back));
		exit;
	}

	private function redirect_target(): string
	{
		$back = isset($_POST['redirect_to']) ? esc_url_raw($_POST['redirect_to']) : home_url('/');
		// Guard against external redirects
		$home = home_url();
		if (strpos($back, $home) !== 0) $back = $home;
		return $back;
	}
}

