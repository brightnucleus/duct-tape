<?php declare(strict_types=1);

// Run in a Config consumer. Only decode the two recorded, local fixtures below.
use BrightNucleus\Config\Config;
use BrightNucleus\Config\ConfigInterface;
use BrightNucleus\Config\ConfigSchema;
use BrightNucleus\Config\ConfigValidatorInterface;

require 'vendor/autoload.php';

final class FixtureValidator implements ConfigValidatorInterface
{
    public function isValid(ConfigInterface $config): bool
    {
        return $config->getKey('db:app.name') === 'café';
    }
}

// PHP 8.0 wrote the inherited delimiter last. PHP 8.1+ writes it first.
// Keep the bytes from the released copies independent of the installed writer.
$prefix = 'O:27:"BrightNucleus\Config\Config":4:{i:0;i:2;i:1;a:2:{s:6:"toggle";b:0;s:2:"db";'
    . 'a:2:{s:8:"app.name";s:5:"café";s:8:"optional";N;}}i:2;a:3:{';
$delimiter = 's:12:"\0*\0delimiter";a:1:{i:0;s:1:":";}';
$properties = 's:9:"\0*\0schema";O:33:"BrightNucleus\Config\ConfigSchema":3:{'
    . 's:10:"\0*\0defined";a:2:{i:0;s:2:"db";i:1;s:6:"toggle";}'
    . 's:11:"\0*\0defaults";a:1:{s:6:"toggle";b:0;}s:11:"\0*\0required";a:1:{i:0;s:2:"db";}}'
    . 's:12:"\0*\0validator";O:16:"FixtureValidator":0:{}';
$payloads = str_replace('\0', "\0", [
    'v0.5.0' => $prefix . $properties . $delimiter . '}i:3;N;}',
    'v0.5.1' => $prefix . $delimiter . $properties . '}i:3;N;}',
]);
$expected = $payloads[PHP_VERSION_ID < 80100 ? 'v0.5.0' : 'v0.5.1'];
$config = new Config(
    config: ['db' => ['app.name' => 'café', 'optional' => null]],
    schema: new ConfigSchema(['db' => ['required' => true], 'toggle' => ['default' => false]]),
    validator: new FixtureValidator(),
    delimiter: ':'
);
if (serialize($config) !== $expected) {
    throw new RuntimeException('Config no longer writes the released format for this PHP version.');
}
foreach ($payloads as $tag => $payload) {
    $restored = unserialize($payload);
    if (!$restored instanceof Config || !$restored->isValid() || $restored->getFlags() !== ArrayObject::ARRAY_AS_PROPS
        || $restored->getKey('db:app.name') !== 'café' || $restored->getKey('toggle') !== false
        || !$restored->hasKey('db:optional') || $restored->getKey('db:optional') !== null
        || serialize($restored) !== $expected) {
        throw new RuntimeException("Config failed to restore the $tag payload.");
    }
}
echo 'PHP ', PHP_VERSION, ' read both Config formats and matched the released writer.', PHP_EOL;
