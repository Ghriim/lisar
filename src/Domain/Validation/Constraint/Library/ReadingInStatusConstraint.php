<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;

/**
 * The reading stands where the change can start from: « Lu » is not given up on, « Abandonné »
 * is not finished — each is reopened first.
 */
final readonly class ReadingInStatusConstraint
{
    public const string READING_STATUS_INVALID = 'reading_status_invalid';

    /**
     * @param list<string>                $statuses   those of ReadingStatusRegistry the change can start from
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(ReadingDataModel $reading, array $statuses, array $violations = []): array
    {
        if (false === in_array($reading->status, $statuses, true)) {
            $violations['status'][] = self::READING_STATUS_INVALID;
        }

        return $violations;
    }
}
