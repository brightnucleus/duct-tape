<?php declare(strict_types=1);

use BrightNucleus\Config\Config;
use BrightNucleus\Dependency\DependencyManager;
use BrightNucleus\Exception\DomainException;
use BrightNucleus\Settings\Settings;

final class SettingsTest extends WP_UnitTestCase
{
    public function testWordPressConsumer(): void
    {
        global $wp_version, $wpdb;
        printf("\nPHP %s, WordPress %s, MySQL %s\n", PHP_VERSION, $wp_version, $wpdb->get_var('SELECT VERSION()'));
        self::assertContains(getenv('WP_VERSION'), [$wp_version, "$wp_version.0"]);
        require_once ABSPATH . 'wp-admin/includes/admin.php';
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
        set_current_screen('dashboard');
        // Avoid WordPress.org update requests and HTTP headers in the offline CLI.
        foreach (['_maybe_update_core', '_maybe_update_plugins', '_maybe_update_themes', 'wp_admin_headers', 'send_frame_options_header'] as $callback) {
            remove_action('admin_init', $callback);
        }
        $GLOBALS['menu'] = [];
        $GLOBALS['submenu'] = [];
        $GLOBALS['admin_page_hooks'] = [];

        $vendor = WP_PLUGIN_DIR . '/' . BN_SETTINGS_PLUGIN . '/vendor/brightnucleus';
        $source = BN_LOCAL_PACKAGE ? '/workspace/settings' : "$vendor/settings";
        $assets = getenv('BN_FIRST') === 'with_assets';
        self::assertSame($assets, is_dir("$vendor/dependencies"));
        self::assertSame($assets, class_exists(DependencyManager::class));
        if ($assets) {
            self::assertSame("$vendor/dependencies/src/DependencyManager.php", (new ReflectionClass(DependencyManager::class))->getFileName());
        }

        // Capture diagnostics starting with the autoload, where PHP reports the old signatures.
        $diagnostics = [];
        $previous = set_error_handler(static function ($level, $message, $file, $line) use (&$diagnostics, &$previous, $source) {
            if (str_starts_with($file, "$source/") || str_starts_with($file, '/workspace/settings/examples/')) {
                $diagnostics[] = $message;
                return true;
            }
            return $previous ? $previous($level, $message, $file, $line) : false;
        });
        try {
            $file = (new ReflectionClass(Settings::class))->getFileName();
            self::assertSame("$source/src/Settings.php", $file);
            $example = require '/workspace/settings/examples/settings.php';
            $manager = null;
            if ($assets) {
                $manager = new DependencyManager(new Config([
                    'scripts' => [['handle' => 'bn-preview', 'src' => '/preview.js']],
                ]), false);
                $manager->register();
            }
            $example['menu_pages'][0]['dependencies'] = ['bn-preview'];
            (new Settings(new Config($example), $manager))->register();
            do_action('admin_menu');
            do_action('admin_init');
            $this->checkExample($assets);
            $this->checkMissingViews($example, $manager);
        } finally {
            restore_error_handler();
        }

        // The locked v0.1.5 control has exactly these four deprecations on PHP 8.6.
        $expected = !BN_LOCAL_PACKAGE && PHP_VERSION_ID >= 80400 ? [
            'BrightNucleus\Settings\Settings::__construct(): Implicitly marking parameter $dependency_manager as nullable is deprecated, the explicit nullable type must be used instead' => 1,
            'Using ${var} in strings is deprecated, use {$var} instead' => 3,
        ] : [];
        printf("Loaded %s, %d Settings diagnostics\n", $file, count($diagnostics));
        self::assertSame($expected, array_count_values($diagnostics));
    }

    private function checkExample(bool $assets): void
    {
        global $wp_settings_sections, $wp_settings_fields, $submenu;
        $option = get_registered_settings()['bn_greeting'];
        self::assertSame('bn_greetings', $option['group']);
        self::assertSame('sanitize_text_field', $option['sanitize_callback']);
        self::assertContains('bn_greeting', apply_filters('allowed_options', [])['bn_greetings']);
        self::assertSame('Welcome message', $wp_settings_sections['bn_greetings']['message']['title']);
        self::assertSame('Greeting', $wp_settings_fields['bn_greetings']['message']['greeting']['title']);
        self::assertContains('bn-greetings-help', array_column($submenu['bn-greetings'], 2));
        $page = get_plugin_page_hookname('bn-greetings', '');
        $help = get_plugin_page_hookname('bn-greetings-help', 'bn-greetings');
        self::assertTrue(has_action($page));
        self::assertTrue(has_action($help));
        self::assertSame($assets, wp_script_is('bn-preview', 'registered'));
        self::assertStringContainsString('<h1>Greeting help</h1>', $this->render($help));
        self::assertFalse(wp_script_is('bn-preview', 'enqueued'));

        $form = $this->render($page);
        self::assertSame($assets, wp_script_is('bn-preview', 'enqueued'));
        self::assertStringContainsString('<h1>Greeting settings</h1>', $form);
        self::assertStringContainsString('action="options.php"', $form);
        self::assertMatchesRegularExpression('/name=["\']option_page["\'] value=["\']bn_greetings["\']/', $form);
        self::assertMatchesRegularExpression('/name=["\']action["\'] value=["\']update["\']/', $form);
        self::assertSame(1, preg_match('/name="_wpnonce"[^>]*value="([^"]+)"/', $form, $nonce));
        self::assertNotFalse(wp_verify_nonce($nonce[1], 'bn_greetings-options'));
        self::assertStringContainsString('Enter a short greeting for visitors.', $form);
        self::assertStringContainsString('name="bn_greeting"', $form);
        self::assertStringContainsString('value=""', $form);
        self::assertTrue(update_option('bn_greeting', '<b>Hello</b> "Ada" & friends'));
        self::assertSame('Hello "Ada" & friends', get_option('bn_greeting'));
        self::assertStringContainsString('value="Hello &quot;Ada&quot; &amp; friends"', $this->render($page));
        self::assertTrue(update_option('bn_greeting', '<b>0</b>'));
        self::assertSame('0', get_option('bn_greeting'));
        self::assertMatchesRegularExpression('/name="bn_greeting"[^>]*value="0"/', $this->render($page));
        self::assertSame($assets ? 1 : 0, count(array_keys(wp_scripts()->queue, 'bn-preview', true)));

        // The page callback queues the script after the admin header has already been printed.
        ob_start();
        try {
            wp_scripts()->do_footer_items();
            self::assertSame($assets ? 1 : 0, substr_count(ob_get_contents(), '/preview.js'));
        } finally {
            ob_end_clean();
        }
    }

    private function render(string $hook): string
    {
        ob_start();
        try {
            do_action($hook);
            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function checkMissingViews(array $example, ?DependencyManager $manager): void
    {
        global $wp_settings_sections, $wp_settings_fields;
        $missing = '/workspace/settings/examples/missing.php';
        unset($example['submenu_pages']);
        $example['menu_pages'][0]['menu_slug'] = 'bn-missing';
        $example['menu_pages'][0]['view'] = $missing;
        $option = $example['settings']['bn_greeting'];
        $option['option_group'] = 'bn_missing';
        $option['sections']['message']['view'] = $missing;
        $option['sections']['message']['fields']['greeting']['view'] = $missing;
        $example['settings'] = ['bn_missing_greeting' => $option];
        $settings = new Settings(new Config($example), $manager);
        $settings->add_pages();
        $settings->init_settings();
        $callbacks = [
            'page' => fn() => $this->render(get_plugin_page_hookname('bn-missing', '')),
            'section' => $wp_settings_sections['bn_missing']['message']['callback'],
            'field' => $wp_settings_fields['bn_missing']['message']['greeting']['callback'],
        ];
        foreach ($callbacks as $type => $callback) {
            try {
                $callback();
                self::fail("Missing $type view did not throw.");
            } catch (DomainException $error) {
                self::assertSame("Invalid settings $type view: $missing", $error->getMessage());
            }
        }
    }
}
