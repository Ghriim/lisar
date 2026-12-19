<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Library;

use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\DataModel\Library\UserBookDataModel;
use App\Domain\Registry\Library\ReadingStatusRegistry;

/** A book is read one time at once: no reading of it is opened while another is « À lire » or « En cours ». */
final readonly class NoOtherOpenReadingConstraint
{
    public const string READING_STILL_OPEN = 'reading_still_open';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(UserBookDataModel $userBook, ?ReadingDataModel $except, array $violations = []): array
    {
        foreach ($userBook->readings as $reading) {
            if ($reading !== $except && true === in_array($reading->status, ReadingStatusRegistry::OPEN, true)) {
                $violations['id'][] = self::READING_STILL_OPEN;

                break;
            }
        }

        return $violations;
    }
}
