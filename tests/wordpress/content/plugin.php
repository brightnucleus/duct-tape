<?php declare(strict_types=1);
/**
 * Plugin Name: Duct Tape custom content fixture
 */

use BrightNucleus\Config\ConfigFactory;
use BrightNucleus\CustomContent\CustomContent;
use BrightNucleus\CustomContent\CustomTaxonomy\Argument;

require __DIR__ . '/vendor/autoload.php';

$config = ConfigFactory::createFromArray([
    'CustomPostType' => ['bn_book' => ['public' => true]],
    'CustomTaxonomy' => ['bn_topic' => [Argument::POST_TYPES => ['bn_book']]],
]);

add_action('init', static function () use ($config): void {
    (new CustomContent($config))->register();
});
