<?php
namespace BasicForm\Admin;

class FormConfig
{
    public static function is_ready(): bool
    {
        return !empty(AdminPage::get('recaptcha_site')) &&
               !empty(AdminPage::get('recaptcha_secret'));
    }

    public static function maybe_show_admin_warning(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (!self::is_ready()) {
            add_action('admin_notices', function () {
                echo '<div class="notice notice-error"><p><strong>Basic Form Plugin:</strong> Please configure your reCAPTCHA keys in <a href="' . esc_url(admin_url('options-general.php?page=basic-form-plugin')) . '">Settings</a> to enable the form.</p></div>';
            });
        }
    }

    public static function recaptcha_site(): ?string
    {
        return AdminPage::get('recaptcha_site');
    }

    public static function recaptcha_secret(): ?string
    {
        return AdminPage::get('recaptcha_secret');
    }

    public static function should_redirect(): bool
    {
        return (bool) AdminPage::get('redirect_enabled');
    }

    public static function redirect_url(): ?string
    {
        return AdminPage::get('redirect_url');
    }

    public static function sync_to_mailchimp(): bool
    {
        return (bool) AdminPage::get('mailchimp_sync');
    }

    public static function mailchimp_list(): ?string
    {
        return AdminPage::get('mailchimp_list');
    }

    public static function mailchimp_secret(): ?string
    {
        return AdminPage::get('mailchimp_secret');
    }

    public static function notify_emails(): array
    {
        $emails = AdminPage::get('notify_emails');

        if (!empty($emails)) {
            return array_map('trim', explode(',', $emails));
        }

        return [get_option('admin_email')];
    }
}
