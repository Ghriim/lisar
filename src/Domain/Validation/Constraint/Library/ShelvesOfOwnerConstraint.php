<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;

/**
 * Every shelf asked for is one of the person's: an id unknown, or someone else's shelf, is refused
 * alike — whether it exists is none of their business.
 */
final readonly class ShelvesOfOwnerConstraint
{
    public const string SHELF_UNKNOWN = 'shelf_unknown';

    /**
     * @param list<int>                   $shelfIds   the ids asked for, a repeated one counting once
     * @param list<ShelfDataModel>        $shelves    those of them found among the person's shelves
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(array $shelfIds, array $shelves, array $violations = []): array
    {
        if (count(array_unique($shelfIds)) !== count($shelves)) {
            $violations['shelfIds'][] = self::SHELF_UNKNOWN;
        }

        return $violations;
    }
}
