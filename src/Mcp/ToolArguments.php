<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Enum\DishCategory;
use App\Enum\DishKind;
use App\Enum\MealTime;
use Mcp\Exception\ToolCallException;

/**
 * Converts raw MCP tool arguments into domain values, with error messages meant for the calling model.
 */
final class ToolArguments
{
    public static function date(string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($value));

        if ($date === false || $date->format('Y-m-d') !== trim($value)) {
            throw new ToolCallException(sprintf('Invalid date "%s", expected the YYYY-MM-DD format.', $value));
        }

        return $date;
    }

    public static function mealTime(string $value): MealTime
    {
        return MealTime::tryFromKey($value) ?? throw new ToolCallException(sprintf(
            'Invalid meal time "%s", expected one of: %s.',
            $value,
            implode(', ', array_map(static fn (MealTime $time): string => $time->getKey(), MealTime::cases()))
        ));
    }

    public static function dishKind(string $value): DishKind
    {
        return DishKind::tryFrom(strtolower(trim($value))) ?? throw new ToolCallException(sprintf(
            'Invalid dish kind "%s", expected one of: %s.',
            $value,
            implode(', ', array_map(static fn (DishKind $kind): string => $kind->value, DishKind::cases()))
        ));
    }

    public static function dishCategory(string $value): DishCategory
    {
        return DishCategory::tryFrom(strtolower(trim($value))) ?? throw new ToolCallException(sprintf(
            'Invalid dish category "%s", expected one of: %s.',
            $value,
            implode(
                ', ',
                array_map(static fn (DishCategory $category): string => $category->value, DishCategory::cases())
            )
        ));
    }

    /**
     * @param array<mixed> $values
     *
     * @return list<string>
     */
    public static function dishNames(array $values): array
    {
        $names = array_values(array_filter(
            array_map(static fn (mixed $value): string => is_string($value) ? trim($value) : '', $values),
            static fn (string $name): bool => $name !== ''
        ));

        if ($names === []) {
            throw new ToolCallException('At least one dish name is required.');
        }

        return $names;
    }
}
