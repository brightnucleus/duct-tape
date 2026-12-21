<?php declare(strict_types=1);

// Run in a disposable Keys consumer. Decode only the local records below.
use BrightNucleus\Keys\Key;
use BrightNucleus\Keys\UUID;
use Composer\InstalledVersions;

require 'vendor/autoload.php';

final class KeyPair extends Key
{
    public function __construct(Key $first, Key $second)
    {
        $this->data = [$first, $second];
    }
}

final class ExternalId extends Key
{
    public function serialize(): string
    {
        return 'id=' . $this->data;
    }

    public function unserialize($serialized)
    {
        $this->data = substr($serialized, 3);
    }
}

$id = new ExternalId('007');
$uuid = UUID::fromString('63ab6383-0ad4-559a-b16b-afcec9cc77e9');
$key = new Key("a\0b");
$record = [$id, new KeyPair($id, $uuid), $uuid, $key, $key];

// Captured from v0.1.2 on PHP 7.4. The pair shares both objects with the surrounding array.
$legacy = 'a:5:{i:0;C:10:"ExternalId":6:{id=007}i:1;C:7:"KeyPair":98:{a:2:{i:0;r:2;i:1;'
    . 'C:23:"BrightNucleus\Keys\UUID":44:{s:36:"63ab6383-0ad4-559a-b16b-afcec9cc77e9";}}}'
    . 'i:2;r:6;i:3;C:22:"BrightNucleus\Keys\Key":10:{s:3:"a' . "\0" . 'b";}i:4;r:9;}';

// Captured from the proposed 0.2.0 on PHP 8.6. A rollback must account for these records.
$current = 'O:22:"BrightNucleus\Keys\Key":1:{s:7:"payload";s:10:"s:3:"a' . "\0" . 'b";";}';
$modern = version_compare(InstalledVersions::getVersion('brightnucleus/keys'), '0.2.0', '>=');
if ($modern) {
    if (serialize($key) !== $current || (string) unserialize($current) !== "a\0b") {
        throw new RuntimeException('Unexpected modern Key record.');
    }
} else {
    // PHP reports the rejected object and then the byte offset as a notice or warning.
    set_error_handler(static function ($level, $message): bool {
        return strpos($message, 'Erroneous data format for unserializing') !== false
            || strpos($message, 'unserialize(): Error at offset') === 0;
    }, E_WARNING | E_NOTICE);
    try {
        if (unserialize($current) !== false) {
            throw new RuntimeException('The old reader unexpectedly accepted a modern record.');
        }
    } finally {
        restore_error_handler();
    }
}

$written = serialize($record);
$prefix = $modern ? 'O:' : 'C:';
if (substr(serialize($key), 0, 2) !== $prefix || substr(serialize($uuid), 0, 2) !== $prefix
    || (!$modern && $written !== $legacy)) {
    throw new RuntimeException('Unexpected native Keys format.');
}

$expectedJson = json_encode(['007', (string) $uuid, "a\0b"]);
foreach ([$legacy, $written] as $bytes) {
    $decoded = unserialize($bytes);
    [$external, $pair, $restored, $first, $again] = $decoded;
    if (!$external instanceof ExternalId || (string) $external !== '007' || $external->serialize() !== 'id=007'
        || !$pair instanceof KeyPair || $pair->jsonSerialize() !== [$external, $restored]
        || !$restored instanceof UUID || !$uuid->equals($restored) || $restored->serialize() !== serialize((string) $uuid)
        || !$first instanceof Key || $first !== $again || (string) $first !== "a\0b"
        || $first->serialize() !== serialize("a\0b") || json_encode([$external, $restored, $first]) !== $expectedJson
        || serialize($decoded) !== $written) {
        throw new RuntimeException('Keys lost a payload, shared reference or JSON value.');
    }
}
echo 'Read v0.1.2 and preserved shared identifiers with the ', $prefix, " writer.\n";
