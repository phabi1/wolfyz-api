<?php

namespace App\Core\Mvc\Controller\Helper;

/**
 * Turns what a use case returned into data for the HTTP response
 * ($this->serialize($output) in a controller).
 *
 * An object gives an array of its public properties, in their declaration
 * order, with snake_case keys (those of the API): "redirectUrl" gives
 * "redirect_url". Values are serialized recursively. Arrays keep their keys;
 * entities (\stdClass) and scalars are left as they are, their keys being
 * those of the database.
 */
final class Serialize
{
    /**
     * @param bool $skipNull Leave out the null properties of the object (not of
     *                       the nested values): for an output whose shape
     *                       depends on the case (error, redirection...)
     */
    public function __invoke(mixed $value, bool $skipNull = false): mixed
    {
        return $this->serialize($value, $skipNull);
    }

    public function serialize(mixed $value, bool $skipNull = false): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($item) => $this->serialize($item), $value);
        }
        if (!is_object($value) || $value instanceof \stdClass || $value instanceof \JsonSerializable || $value instanceof \DateTimeInterface) {
            return $value;
        }

        $data = [];
        foreach ((new \ReflectionObject($value))->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->isStatic()) {
                continue;
            }
            $propertyValue = $property->getValue($value);
            if ($skipNull && $propertyValue === null) {
                continue;
            }
            $data[self::snakeCase($property->getName())] = $this->serialize($propertyValue);
        }

        return $data;
    }

    private static function snakeCase(string $name): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $name));
    }
}
