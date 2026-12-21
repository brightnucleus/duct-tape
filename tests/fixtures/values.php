<?php declare(strict_types=1);

// Run in an Options Store consumer without WordPress. Keep the saved bytes across repository instances.
use BrightNucleus\Form\Control\ReadOnlyText;
use BrightNucleus\Form\Control\Text;
use BrightNucleus\OptionsStore\Option\StringOption;
use BrightNucleus\OptionsStore\OptionRepository\IdentityMap;
use BrightNucleus\OptionsStore\OptionRepository\WordPressOptionRepository;
use BrightNucleus\Values\EscapeTarget;
use BrightNucleus\Values\Value;
use Composer\InstalledVersions;

require 'vendor/autoload.php';

function get_option(string $key, $fallback = false)
{
    return $GLOBALS['options'][$key] ?? $fallback;
}

function update_option(string $key, $value): bool
{
    $GLOBALS['options'][$key] = $value;
    return true;
}

function openRepository(): WordPressOptionRepository
{
    IdentityMap::getInstance()->purge();
    return new WordPressOptionRepository('demo_', [
        new StringOption('label', 'default', Value::CAN_BE_EMPTY),
    ]);
}

$raw = '<b>café</b> & "tea" for O\'Neil';
$stored = 'café & &#34;tea&#34; for O&#39;Neil';
$html = '&lt;b&gt;café&lt;/b&gt; &amp; &quot;tea&quot; for O&#039;Neil';
$attribute = 'café &amp; &quot;tea&quot; for O&#039;Neil';
$js = "&lt;b&gt;café&lt;/b&gt; &amp; &quot;tea&quot; for O\\'Neil";
$reloaded = 'café &amp; &amp;#34;tea&amp;#34; for O&amp;#39;Neil';

$repository = openRepository();
$option = $repository->find('label');
$option->setValue($raw, false);
if ($option() !== $html || $option->escape(EscapeTarget::ATTRIBUTE) !== $attribute
    || $option(EscapeTarget::JS) !== $js || (string) $option !== $raw) {
    throw new RuntimeException('Unexpected output for the original value.');
}

if (InstalledVersions::isInstalled('brightnucleus/form')) {
    $input = '<input type="text" name="label" id="label" value="' . $attribute . '" placeholder=""';
    if ((new Text($option))->renderInput() !== $input . '>'
        || (new ReadOnlyText($option))->renderInput() !== $input . ' readonly>') {
        throw new RuntimeException('Form changed the escaped attribute.');
    }
    echo "Both Form text controls preserved the attribute.\n";
}

if (!$repository->save($option) || get_option('demo_label') !== $stored || $option->getValue() !== $raw) {
    throw new RuntimeException('Saving changed the original value or stored unexpected bytes.');
}
$repository = openRepository();
$option = $repository->find('label');
if ($option->getValue() !== $stored || $option() !== $reloaded
    || !$repository->save($option) || get_option('demo_label') !== $stored) {
    throw new RuntimeException('Reloading or saving a second time changed the stored representation.');
}

$option->setValue('0');
if (openRepository()->find('label')->getValue() !== '0') {
    throw new RuntimeException('The optional string lost its zero.');
}
echo "Preserved raw, stored and escaped values across saves, including string zero.\n";
