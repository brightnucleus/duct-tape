<?php declare(strict_types=1);

use BrightNucleus\Collection\Criteria;
use BrightNucleus\Collection\PostCollection;
use BrightNucleus\Collection\PostMetaQueryGenerator;
use BrightNucleus\Config\Config;
use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\CustomContent\CustomContent;
use BrightNucleus\CustomContent\CustomPostType\Message;
use BrightNucleus\Dependency\DependencyManager;
use BrightNucleus\Dependency\ScriptHandler;
use BrightNucleus\Exception\InvalidArgumentException;
use BrightNucleus\Invoker\FunctionInvokerTrait;
use BrightNucleus\Invoker\Helper;
use BrightNucleus\Invoker\InstantiatorTrait;
use BrightNucleus\Localization\LocalizationTrait;
use BrightNucleus\Shortcode\Exception\FailedToInstantiateObject;
use BrightNucleus\Shortcode\ShortcodeAttsParser;
use BrightNucleus\Shortcode\ShortcodeManager;
use BrightNucleus\Shortcode\TemplatedShortcode;
use BrightNucleus\View\Location\FilesystemLocation;
use BrightNucleus\View\Location\Locations;
use BrightNucleus\View\ViewBuilder;
use BrightNucleus\Views;
use Composer\InstalledVersions;
use Doctrine\Common\Collections\ArrayCollection;

final class ConsumerTest extends WP_UnitTestCase
{
    public function testWordPressConsumer(): void
    {
        global $wp_version, $wpdb;
        printf("\nPHP %s, WordPress %s, MySQL %s\n", PHP_VERSION, $wp_version, $wpdb->get_var('SELECT VERSION()'));
        self::assertContains(getenv('WP_VERSION'), [$wp_version, "$wp_version.0"]);
        $render = WP_PLUGIN_DIR . '/' . BN_RENDER_PLUGIN . '/vendor/brightnucleus';
        $content = WP_PLUGIN_DIR . '/' . BN_CONTENT_PLUGIN . '/vendor/brightnucleus';
        $first = getenv('BN_FIRST');
        $localConfig = BN_LOCAL_PACKAGE === 'config' && in_array(getenv('BN_MODE'), ['local', $first . '_only'], true);
        $config = $localConfig ? '/workspace/config' : ($first === 'content' ? $content : $render) . '/config';
        $this->assertSource(ConfigFactory::class, $config);
        $this->assertSource(Config::class, $config);
        $this->assertSource(CustomContent::class, BN_LOCAL_PACKAGE === 'custom-content' ? '/workspace/custom-content' : "$content/custom-content");
        $this->assertSource(LocalizationTrait::class, "$content/localization");
        $this->assertSource(DependencyManager::class, BN_LOCAL_PACKAGE === 'dependencies' ? '/workspace/dependencies' : "$render/dependencies");
        $this->assertSource(ShortcodeManager::class, BN_LOCAL_PACKAGE === 'shortcodes' ? '/workspace/shortcodes' : "$render/shortcodes");
        $view = BN_LOCAL_PACKAGE === 'view' ? '/workspace/view' : "$render/view";
        $this->assertSource(ViewBuilder::class, $view);
        // Check the requested package in both the published and local installs.
        $comparison = explode('=', (string) getenv('BN_LOCAL'))[0];
        if ($comparison === 'view') {
            // Both loaders are registered before init. The second plugin prepends its loader.
            $second = $first === 'render' ? $content : $render;
            $this->assertSource(Locations::class, $view);
            $this->assertSource(ArrayCollection::class, dirname($second) . '/doctrine/collections');
        }

        $this->checkContent();
        if ($comparison === 'custom-content') {
            $this->checkPostMessages();
        }
        self::assertTrue(shortcode_exists('bn_greeting'));
        self::assertTrue(wp_script_is('bn-greeting', 'registered'));
        self::assertFalse(wp_script_is('bn-greeting', 'enqueued'));

        $firstOutput = do_shortcode('[bn_greeting tone="bright"]Hello & welcome[/bn_greeting]');
        self::assertSame('<p class="bright">Hello &amp; welcome</p>', $firstOutput);
        $secondOutput = do_shortcode('[bn_greeting tone="unknown"]Again[/bn_greeting]');
        self::assertSame('<p class="calm">Again</p>', $secondOutput);
        self::assertSame(1, count(array_keys(wp_scripts()->queue, 'bn-greeting', true)));
        $data = wp_scripts()->get_data('bn-greeting', 'data');
        self::assertSame('var bnGreeting = {"tone":"bright"};', $data);
        echo "$firstOutput $secondOutput, one enqueue, $data\n";

        $this->checkShortcodeViews();
        if ($comparison === 'shortcodes') {
            $this->checkShortcodeContext();
        }
        $this->checkAssets();
        if ($comparison === 'dependencies') {
            $this->checkDependencyScripts();
        }
        if ($comparison === 'invoker') {
            $this->checkInvoker(BN_LOCAL_PACKAGE === 'invoker' ? '/workspace/invoker' : "$render/invoker");
        }
        if (getenv('BN_COLLECTION')) {
            $this->checkCollection();
        }
    }

    private function checkInvoker(string $root): void
    {
        // Core supplies its own alias before plugins load when PHP's alias is disabled.
        self::assertSame(ABSPATH . WPINC . '/compat.php', (new ReflectionFunction('_'))->getFileName());
        $this->assertSource(FunctionInvokerTrait::class, $root);
        $this->assertSource(InstantiatorTrait::class, $root);
        $this->assertSource(Helper::class, $root);

        try {
            (new ScriptHandler())->register(['src' => '/missing-handle.js']);
            self::fail('Script registration must reject a missing handle.');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('wp_register_script', $exception->getMessage());
        }

        $config = ConfigFactory::createFromArray(['bn_invalid' => ['custom_class' => 'MissingShortcode']]);
        try {
            (new ShortcodeManager($config))->register();
            self::fail('A missing shortcode class must fail registration.');
        } catch (FailedToInstantiateObject $exception) {
            self::assertInstanceOf(InvalidArgumentException::class, $exception->getPrevious());
            self::assertStringContainsString('MissingShortcode', $exception->getPrevious()->getMessage());
        }
    }

    private function checkContent(): void
    {
        self::assertTrue(post_type_exists('bn_book'));
        self::assertTrue(taxonomy_exists('bn_topic'));
        self::assertTrue(is_object_in_taxonomy('bn_book', 'bn_topic'));
        self::assertTrue(is_textdomain_loaded('bn-custom-content'));
        $book = get_post_type_object('bn_book');
        self::assertSame('Elemente', $book->labels->name);
        self::assertSame('Element bearbeiten', $book->labels->edit_item);
        self::assertSame('Bibliothek', $book->labels->menu_name);
        self::assertTrue($book->show_in_rest);
        self::assertSame('edit_books', $book->cap->edit_posts);
        self::assertSame([['core/paragraph', ['placeholder' => 'Summary']]], $book->template);
        self::assertSame('all', $book->template_lock);
        $topic = get_taxonomy('bn_topic');
        self::assertSame('Taxonomien', $topic->labels->name);
        // The compiled v0.2.0 catalog still has the English singular in both cases.
        $version = InstalledVersions::getPrettyVersion('brightnucleus/custom-content');
        $singular = ltrim($version, 'v') === '0.2.0' ? 'Taxonomy' : 'Taxonomie';
        self::assertSame("$singular bearbeiten", $topic->labels->edit_item);
        self::assertSame(strtolower($singular), _x('taxonomy', 'taxonomy lower case singular name', 'bn-custom-content'));
        self::assertTrue($topic->show_in_rest);
        self::assertSame('assign_topics', $topic->cap->assign_terms);
        self::assertSame('manage_categories', $topic->cap->edit_terms);
    }

    private function checkPostMessages(): void
    {
        global $post;
        $previous = $post;
        try {
            $post = self::factory()->post->create_and_get(['post_type' => 'bn_book', 'post_status' => 'publish']);
            $url = get_permalink($post);
            $messages = apply_filters('post_updated_messages', ['post' => ['Existing']]);
            self::assertSame(['Existing'], $messages['post']);
            self::assertArrayHasKey('bn_book', $messages);
            $book = $messages['bn_book'];
            self::assertSame('Element gespeichert.', $book[Message::ELEMENT_SAVED]);
            self::assertStringContainsString('Element veröffentlicht.', $book[Message::ELEMENT_PUBLISHED]);
            self::assertStringContainsString('href="' . esc_url($url) . '"', $book[Message::ELEMENT_PUBLISHED]);
            self::assertStringContainsString(
                'href="' . esc_url(add_query_arg('preview', 'true', $url)) . '"',
                $book[Message::ELEMENT_SUBMITTED]
            );
        } finally {
            $post = $previous;
        }
    }

    private function checkShortcodeViews(): void
    {
        $views = WP_PLUGIN_DIR . '/' . BN_RENDER_PLUGIN . '/views';
        Views::addLocation(new FilesystemLocation($views));
        // v0.5.0 requires the exact parameter name. The candidate must accept a renamed one.
        $version = InstalledVersions::getPrettyVersion('brightnucleus/shortcodes');
        $factory = ltrim($version, 'v') === '0.5.0'
            ? static fn($config) => new ShortcodeAttsParser($config)
            : static fn($options) => new ShortcodeAttsParser($options);
        $config = ConfigFactory::createFromArray([
            'bn_fallback' => [
                'view' => 'greeting',
                'custom_atts_parser' => $factory,
                'atts' => ['tone' => ['default' => 'quiet', 'validate' => 'sanitize_key']],
            ],
        ]);
        (new ShortcodeManager($config))->register();
        self::assertSame('<p class="quiet">A &amp; B</p>', do_shortcode('[bn_fallback]A & B[/bn_fallback]'));

        $config = ConfigFactory::createFromArray([
            'bn_notice' => [
                'view' => "$views/notice.php",
                'custom_class' => TemplatedShortcode::class,
                'atts' => ['label' => ['default' => '', 'validate' => 'sanitize_text_field']],
            ],
        ]);
        // Each loader caches the first match. Register a fresh one for each lookup.
        $render = static function () use ($config): string {
            (new ShortcodeManager($config))->register();
            return do_shortcode('[bn_notice label="A & B"]');
        };
        $parent = static fn() => __DIR__ . '/themes/parent';
        $child = static fn() => __DIR__ . '/themes/child';
        try {
            self::assertSame('plugin A &amp; B', $render());
            add_filter('template_directory', $parent);
            self::assertSame('parent A &amp; B', $render());
            add_filter('stylesheet_directory', $child);
            self::assertSame('child A &amp; B', $render());
        } finally {
            remove_filter('stylesheet_directory', $child);
            remove_filter('template_directory', $parent);
        }
    }

    private function checkShortcodeContext(): void
    {
        $assets = new DependencyManager(ConfigFactory::createFromArray(['scripts' => [[
            'handle' => 'bn-counter',
            'src' => '/counter.js',
            'localize' => [
                'name' => 'bnCounter',
                'data' => static fn(array $context) => ['label' => $context['label'] ?? 'missing'],
            ],
        ]]]), false);
        $assets->register();
        $config = ConfigFactory::createFromArray(['bn_counter' => [
            'view' => WP_PLUGIN_DIR . '/' . BN_RENDER_PLUGIN . '/views/notice.php',
            'dependencies' => ['bn-counter'],
            'custom_class' => static function (Config $config, $shortcode_tag, ...$rest) use ($assets) {
                self::assertSame('bn_counter', $shortcode_tag);
                self::assertSame(['bn-counter'], $config->getKey('dependencies'));
                self::assertSame($assets, $rest['dependencies']);
                return TemplatedShortcode::class;
            },
            'atts' => ['label' => ['default' => '3', 'validate' => 'sanitize_text_field']],
        ]]);
        $manager = new ShortcodeManager($config, $assets);
        $manager->register();

        // v0.5.0 filters '0' out of both the template and the localization callback.
        $version = InstalledVersions::getPrettyVersion('brightnucleus/shortcodes');
        $first = ltrim($version, 'v') === '0.5.0' ? 'missing' : '0';
        self::assertFalse(wp_script_is('bn-counter', 'enqueued'));
        self::assertSame("plugin $first", do_shortcode('[bn_counter label="0"]'));
        self::assertSame('plugin 7', $manager->do_tag('bn_counter', ['label' => '7']));
        self::assertSame('plugin 3', do_shortcode('[bn_counter]'));
        self::assertSame(1, count(array_keys(wp_scripts()->queue, 'bn-counter', true)));
        self::assertSame('var bnCounter = {"label":"' . $first . '"};', wp_scripts()->get_data('bn-counter', 'data'));
    }

    private function checkAssets(): void
    {
        global $wp_version;
        $assets = new DependencyManager(ConfigFactory::createFromArray([
            'scripts' => [
                [
                    'handle' => 'bn-reader', 'src' => '/reader.js', 'deps' => ['jquery'], 'ver' => '1.2',
                    'in_footer' => true,
                    'localize' => ['name' => 'bnReader', 'data' => ['view' => 'book']],
                ],
                [
                    'handle' => 'bn-index', 'src' => '/index.js',
                    'localize' => ['name' => 'bnIndex', 'data' => ['view' => 'topic']],
                ],
            ],
            'styles' => [[
                'handle' => 'bn-print', 'src' => '/print.css', 'deps' => ['dashicons'], 'ver' => '2', 'media' => 'print',
            ]],
        ]));
        $assets->register();
        self::assertTrue(wp_script_is('bn-reader', 'registered'));
        self::assertTrue(wp_style_is('bn-print', 'registered'));
        self::assertFalse(wp_script_is('bn-reader', 'enqueued'));
        self::assertFalse(wp_script_is('bn-index', 'enqueued'));
        self::assertFalse(wp_style_is('bn-print', 'enqueued'));
        $script = wp_scripts()->registered['bn-reader'];
        $style = wp_styles()->registered['bn-print'];
        self::assertSame(['/reader.js', ['jquery'], '1.2'], [$script->src, $script->deps, $script->ver]);
        self::assertSame(['/print.css', ['dashicons'], '2', 'print'], [$style->src, $style->deps, $style->ver, $style->args]);

        // v0.3.5 loses the footer flag when WordPress changes the parameter name in 6.3.
        $version = InstalledVersions::getPrettyVersion('brightnucleus/dependencies');
        $lostFooter = ltrim($version, 'v') === '0.3.5' && version_compare($wp_version, '6.3', '>=');
        self::assertSame($lostFooter ? false : 1, wp_scripts()->get_data('bn-reader', 'group'));
        self::assertTrue(wp_localize_script('bn-reader', 'bnOther', ['source' => 'core']));
        self::assertTrue($assets->enqueue_handle('bn-reader'));
        self::assertTrue(wp_script_is('bn-reader', 'enqueued'));
        do_action('wp_enqueue_scripts');
        self::assertTrue(wp_script_is('bn-index', 'enqueued'));
        self::assertTrue(wp_style_is('bn-print', 'enqueued'));
        self::assertTrue($assets->enqueue_handle('bn-index'));
        self::assertSame(1, count(array_keys(wp_scripts()->queue, 'bn-reader', true)));
        self::assertSame(1, count(array_keys(wp_scripts()->queue, 'bn-index', true)));
        self::assertSame(1, count(array_keys(wp_styles()->queue, 'bn-print', true)));
        self::assertSame(
            'var bnReader = {"view":"book"};' . "\n" . 'var bnOther = {"source":"core"};',
            wp_scripts()->get_data('bn-reader', 'data')
        );
        self::assertSame('var bnIndex = {"view":"topic"};', wp_scripts()->get_data('bn-index', 'data'));
    }

    private function checkDependencyScripts(): void
    {
        global $wp_version;
        $version = InstalledVersions::getPrettyVersion('brightnucleus/dependencies');
        $legacy = ltrim($version, 'v') === '0.3.5';
        $modern = version_compare($wp_version, '6.3', '>=');
        $manager = new DependencyManager(ConfigFactory::createFromArray(['scripts' => [
            [
                'handle' => 'bn-footer', 'src' => '/bn-footer.js', 'in_footer' => true,
                'add_inline' => 'window.bnReady();',
            ],
            [
                'handle' => 'bn-options', 'src' => '/bn-options.js', 'in_footer' => true,
                'args' => ['in_footer' => false, 'strategy' => 'defer'],
            ],
        ]]));
        $manager->register();
        $manager->enqueue_handle('bn-footer');
        $manager->enqueue_handle('bn-options');
        $scripts = wp_scripts();
        self::assertSame($modern ? 'defer' : false, $scripts->get_data('bn-options', 'strategy'));

        // Check the emitted tags. A registered footer flag alone cannot prove placement.
        $handles = ['bn-footer', 'bn-options'];
        ob_start();
        try {
            $scripts->do_items($handles, 0);
            $head = ob_get_contents();
            ob_clean();
            $scripts->do_items($handles, 1);
            $footer = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $lostFooter = $legacy && $modern;
        self::assertSame($lostFooter ? 1 : 0, substr_count($head, '/bn-footer.js'));
        self::assertSame($lostFooter ? 0 : 1, substr_count($footer, '/bn-footer.js'));
        self::assertSame($modern ? 1 : 0, substr_count($head, '/bn-options.js'));
        self::assertSame($modern ? 0 : 1, substr_count($footer, '/bn-options.js'));
        self::assertSame($legacy ? 2 : 1, substr_count($head . $footer, 'window.bnReady();'));

        $manual = new DependencyManager(ConfigFactory::createFromArray(['scripts' => [[
            'handle' => 'bn-editor', 'src' => '/editor.js',
            'is_needed' => static fn(array $context) => $context['wp_context'] === 'edit.php',
        ]]]), false);
        $manual->register();
        try {
            $manual->enqueue_handle('bn-editor', 'edit.php');
        } catch (TypeError $error) {
            if (!$legacy || !str_contains($error->getMessage(), 'offset of type string')) {
                throw $error;
            }
        }
        self::assertSame(!$legacy, wp_script_is('bn-editor', 'enqueued'));
    }

    private function assertSource(string $class, string $root): void
    {
        $file = (new ReflectionClass($class))->getFileName();
        echo "$class from $file\n";
        self::assertStringStartsWith("$root/", $file);
    }

    private function checkCollection(): void
    {
        global $wpdb;
        $loader = require '/suite/vendor/autoload.php';
        $loader->addPsr4('BrightNucleus\\Collection\\', '/workspace/collection/src');
        $this->assertSource(PostCollection::class, '/workspace/collection');
        $published = self::factory()->post->create(['post_status' => 'publish']);
        $draft = self::factory()->post->create(['post_status' => 'draft']);
        $metaId = add_post_meta($published, 'bn_label', 'sale_50% off');
        // Each draft value matches only if one literal LIKE wildcard is left unescaped.
        add_post_meta($draft, 'bn_label', 'saleX50% off');
        add_post_meta($draft, 'bn_label', 'sale_500 off');
        $posts = new PostCollection(new WP_Query([
            'post__in' => [$published, $draft],
            'post_status' => 'publish',
            'cache_results' => false,
        ]));
        self::assertFalse($posts->isHydrated());
        self::assertSame([$published], wp_list_pluck($posts->toArray(), 'ID'));
        self::assertTrue($posts->isHydrated());
        $queries = $wpdb->num_queries;
        self::assertSame($published, $posts->first()->ID);
        self::assertSame($queries, $wpdb->num_queries);
        self::assertSame('sale_50% off', $posts->getPropertyCache()->get($published)->get('bn_label'));

        $expr = Criteria::expr();
        $criteria = Criteria::create()
            ->where($expr->eq('key', 'bn_label'))
            ->andWhere($expr->contains('value', 'sale_50%'));
        $query = (new PostMetaQueryGenerator($criteria))->getQuery();
        $ids = $wpdb->get_col($query);
        self::assertSame('', $wpdb->last_error);
        self::assertSame([$metaId], array_map('intval', $ids));
        echo "Collection returned published post $published and excluded draft $draft\n";
    }
}
