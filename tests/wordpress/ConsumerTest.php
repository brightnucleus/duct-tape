<?php declare(strict_types=1);

use BrightNucleus\Collection\Criteria;
use BrightNucleus\Collection\PostCollection;
use BrightNucleus\Collection\PostMetaQueryGenerator;
use BrightNucleus\Config\Config;
use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\CustomContent\CustomContent;
use BrightNucleus\Dependency\DependencyManager;
use BrightNucleus\Shortcode\ShortcodeManager;
use BrightNucleus\View\ViewBuilder;

final class ConsumerTest extends WP_UnitTestCase
{
    public function testWordPressConsumer(): void
    {
        global $wp_version, $wpdb;
        printf("\nPHP %s, WordPress %s, MySQL %s\n", PHP_VERSION, $wp_version, $wpdb->get_var('SELECT VERSION()'));
        self::assertContains(getenv('WP_VERSION'), [$wp_version, "$wp_version.0"]);
        $mode = getenv('BN_MODE');
        $first = getenv('BN_FIRST') === 'content' ? 'content' : $mode;
        $render = WP_PLUGIN_DIR . "/$mode/vendor/brightnucleus";
        $config = WP_PLUGIN_DIR . "/$first/vendor/brightnucleus/config";
        $this->assertSource(ConfigFactory::class, $config);
        $this->assertSource(Config::class, $config);
        $this->assertSource(CustomContent::class, WP_PLUGIN_DIR . '/content/vendor/brightnucleus/custom-content');
        $this->assertSource(DependencyManager::class, "$render/dependencies");
        $this->assertSource(ShortcodeManager::class, "$render/shortcodes");
        $this->assertSource(ViewBuilder::class, $mode === 'local' ? '/workspace/view' : "$render/view");

        self::assertTrue(post_type_exists('bn_book'));
        self::assertTrue(taxonomy_exists('bn_topic'));
        self::assertTrue(is_object_in_taxonomy('bn_book', 'bn_topic'));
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

        if (getenv('BN_COLLECTION')) {
            $this->checkCollection();
        }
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
