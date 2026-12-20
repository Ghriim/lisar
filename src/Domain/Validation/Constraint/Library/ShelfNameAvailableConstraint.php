<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;

/** Two shelves of the same name would be told apart by nothing on the page. */
final readonly class ShelfNameAvailableConstraint
{
    public const string SHELF_NAME_ALREADY_USED = 'shelf_name_already_used';

    /**
     * @param ShelfDataModel|null         $sameName   the person's shelf of that name, if any
     * @param int|null                    $exceptId   the shelf being renamed, which may keep its own name
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(?ShelfDataModel $sameName, ?int $exceptId = null, array $violations = []): array
    {
        // Spelled out: a creation has no id, which a straight comparison would take for a match.
        if (null !== $sameName && (null === $exceptId || $sameName->id !== $exceptId)) {
            $violations['name'][] = self::SHELF_NAME_ALREADY_USED;
        }

        return $violations;
    }
}
