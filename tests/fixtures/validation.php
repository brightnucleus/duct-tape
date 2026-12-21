<?php declare(strict_types=1);

// Run in a consumer with both Keys and Values installed.
use BrightNucleus\Exception\ExceptionInterface;
use BrightNucleus\Keys\Exception\FailedToValidate as InvalidKey;
use BrightNucleus\Keys\Key;
use BrightNucleus\Validation\Exception\ValidationException;
use BrightNucleus\Validation\Validatable;
use BrightNucleus\Values\Exception\FailedToValidate as InvalidValue;
use BrightNucleus\Values\Value\IntegerValue;

require 'vendor/autoload.php';

function checkValidator(Validatable $validator, $valid, $invalid, string $failure): void
{
    if (!$validator::isValid($valid) || $validator->validate($valid) !== $valid || $validator::isValid($invalid)) {
        throw new RuntimeException('Unexpected validation result for ' . get_class($validator));
    }

    try {
        $validator->validate($invalid);
    } catch (ValidationException $error) {
        if (!$error instanceof ExceptionInterface || get_class($error) !== $failure) {
            throw $error;
        }
        $error->setModule('orders');
        if ($error->getModule() !== 'orders') {
            throw new RuntimeException('Lost the validation failure module.');
        }
        return;
    }
    throw new RuntimeException("Expected $failure.");
}

final class OrderKey extends Key
{
    public static function isValid($value): bool
    {
        return is_string($value) && $value !== '';
    }

    public function validate($value)
    {
        if (!self::isValid($value)) {
            throw InvalidKey::fromValueForClass($value, self::class);
        }
        return parent::validate($value);
    }
}

checkValidator(new OrderKey('007'), '007', '', InvalidKey::class);
checkValidator(new IntegerValue(42), 0, '0', InvalidValue::class);
echo "Keys and Values preserved types and both exception contracts.\n";
