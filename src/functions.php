<?php
declare(strict_types=1);

namespace LotGD2;

use LotGD2\Entity\Character\CharacterSpecialty;

if (!function_exists("LotGD2\array_filter_class")) {
    /**
     * @template T of object
     * @param list<mixed> $array
     * @param class-string<T> $className
     * @param bool $allowString
     * @return ($allowString is true ? array<int, T|class-string<T>> : array<int, T>)
     */
    function array_filter_class(array $array, string $className, bool $allowString = true): array
    {
        return array_filter($array, fn (mixed $value) => is_a($value, $className, allow_string: $allowString));
    }
}

if (!function_exists("LotGD2\cumSum")) {
    /**
     * Returns the cumulative sum of an array.
     * @param list<int|float> $array
     * @return list<int|float>
     * @example assert(cumSum([1, 2, 3]) === [1, 3, 6])
     */
    function cumSum(array $array): array
    {
        $sum = 0;
        return array_map(static function (int|float $value) use (&$sum): int|float {
            $sum += $value;
            return $sum;
        }, $array);
    }
}
