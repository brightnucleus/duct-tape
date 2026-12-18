<?php declare(strict_types=1);
/**
 * Plugin Name: Duct Tape custom content fixture
 */

use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\CustomContent\CustomContent;
use BrightNucleus\CustomContent\CustomTaxonomy\Argument;

require __DIR__ . '/vendor/autoload.php';

$config = ConfigFactory::createFromArray([
    'CustomPostType' => ['bn_book' => [
        'public' => true,
        'show_in_rest' => true,
        'labels' => ['menu_name' => 'Bibliothek'],
        'capabilities' => ['edit_posts' => 'edit_books'],
        'template' => [['core/paragraph', ['placeholder' => 'Summary']]],
        'template_lock' => 'all',
    ]],
    'CustomTaxonomy' => ['bn_topic' => [
        Argument::POST_TYPES => ['bn_book'],
        'show_in_rest' => true,
        'capabilities' => ['assign_terms' => 'assign_topics'],
    ]],
]);

add_filter('bn_library_locale', static function (string $locale, string $domain): string {
    return $domain === 'bn-custom-content' ? 'de_DE' : $locale;
}, 10, 2);

add_action('init', static function () use ($config): void {
    (new CustomContent($config))->register();
});
