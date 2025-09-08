<?php
namespace BasicForm\Admin;

class AdminPage
{
    private static string $option_group = 'basic_form_plugin_group';
    private static string $option_name  = 'basic_form_plugin_options';

    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'add_menu']);
        add_action('admin_init', [self::class, 'register_settings']);
    }

    public static function add_menu(): void
    {
        add_options_page(
            'Basic Form Plugin Settings',
            'Basic Form Plugin',
            'manage_options',
            'basic-form-plugin',
            [self::class, 'render_page']
        );
    }

    public static function register_settings(): void
    {
        register_setting(self::$option_group, self::$option_name, [
            'sanitize_callback' => [self::class, 'sanitize']
        ]);

        add_settings_section(
            'basic_form_main',
            'Form Configuration',
            fn() => print('<p>Configure reCAPTCHA, Mailchimp, and behavior.</p>'),
            self::$option_name
        );

        $fields = [
            'recaptcha_site' => 'reCAPTCHA Site Key',
            'recaptcha_secret' => 'reCAPTCHA Secret Key',
            'mailchimp_list' => 'Mailchimp List ID',
            'mailchimp_secret' => 'Mailchimp API Key',
            'redirect_enabled' => 'Enable Redirect After Submit',
            'redirect_url' => 'Redirect URL',
            'mailchimp_sync' => 'Sync Submissions to Mailchimp',
            'notify_emails' => 'Notification Emails (comma-separated)',
        ];

        foreach ($fields as $id => $label) {
            add_settings_field(
                $id,
                $label,
                [self::class, 'render_field'],
                self::$option_name,
                'basic_form_main',
                ['id' => $id, 'label' => $label]
            );
        }
    }

    public static function sanitize(array $input): array
    {
        $output = [];
        $output['recaptcha_site']   = sanitize_text_field($input['recaptcha_site'] ?? '');
        $output['recaptcha_secret'] = sanitize_text_field($input['recaptcha_secret'] ?? '');
        $output['mailchimp_list']   = sanitize_text_field($input['mailchimp_list'] ?? '');
        $output['mailchimp_secret'] = sanitize_text_field($input['mailchimp_secret'] ?? '');
        $output['redirect_enabled'] = !empty($input['redirect_enabled']) ? 1 : 0;
        $output['redirect_url']     = esc_url_raw($input['redirect_url'] ?? '');
        $output['mailchimp_sync']   = !empty($input['mailchimp_sync']) ? 1 : 0;
        $output['notify_emails']    = sanitize_textarea_field($input['notify_emails'] ?? '');
        return $output;
    }

    public static function render_field(array $args): void
    {
        $options = get_option(self::$option_name, []);
        $id      = esc_attr($args['id']);
        $value   = $options[$id] ?? '';

        switch ($id) {
            case 'redirect_enabled':
            case 'mailchimp_sync':
                printf(
                    '<input type="checkbox" id="%1$s" name="%2$s[%1$s]" value="1" %3$s />',
                    $id,
                    self::$option_name,
                    checked(1, $value, false)
                );
                break;

            case 'notify_emails':
                printf(
                    '<textarea id="%1$s" name="%2$s[%1$s]" rows="3" cols="50">%3$s</textarea>',
                    $id,
                    self::$option_name,
                    esc_textarea($value)
                );
                break;

            default:
                printf(
                    '<input type="text" id="%1$s" name="%2$s[%1$s]" value="%3$s" class="regular-text" />',
                    $id,
                    self::$option_name,
                    esc_attr($value)
                );
        }
    }

    public static function render_page(): void
    {
        ?>
        <div class="wrap">
            <h1>Basic Form Plugin Settings</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields(self::$option_group);
                do_settings_sections(self::$option_name);
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }

    public static function get(string $key, $default = null)
    {
        $options = get_option(self::$option_name, []);
        return $options[$key] ?? $default;
    }
}
