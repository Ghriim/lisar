<?php

declare(strict_types=1);

namespace App\Domain\Evaluator\Gamification;

use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Registry\Library\EditionFormatRegistry;
use App\Domain\Registry\Library\ReadingStatusRegistry;

/**
 * What an ended reading earns, and where, by the edition it is read in.
 *
 * On paper: 10 per page read to Intelligence — every page when it is read, the pages up to its
 * stopping page when it is abandoned.
 *
 * In audio: 80 % of what the edition's theoretical pages would earn on paper — the same book earns
 * the same, however slow its narration —, or, with no pages known, 4 per minute (300 pages are some
 * 10 hours heard: 2 400, 80 % of 3 000). Abandoned, it earns that much in proportion to the minutes
 * heard.
 *
 * Either way, read to the end, 100 to Volonté for finishing what was started. One base for every
 * book: a base per genre may come.
 *
 * A reading ended keeps the edition it was read in, so changing editions since moves nothing. A reading still open is
 * answered as read now, in the edition owned: what finishing it would earn.
 *
 * @implements XpEvaluatorInterface<ReadingDataModel>
 */
final readonly class ReadingXpEvaluator implements XpEvaluatorInterface
{
    public const int PER_PAGE = 10;

    /** What an audio edition earns of its book on paper, in percent. */
    public const int AUDIO_SHARE = 80;

    /** An audio edition's base when its theoretical pages are unknown. */
    public const int PER_MINUTE = 4;

    public const int FINISHING_BONUS = 100;

    private const string READING_STAT = StatRegistry::INTELLIGENCE;

    private const string FINISHING_BONUS_STAT = StatRegistry::WILLPOWER;

    public function __construct(
        private ExperienceGainDataModelFactory $experienceGainDataModelFactory,
        private DayClockContractGateway $clock,
    ) {
    }

    public function evaluate(DataModelInterface $source): array
    {
        $isAbandoned = ReadingStatusRegistry::ABANDONED === $source->status;
        $amount = EditionFormatRegistry::AUDIO === $source->edition->format ? $this->heard($source, $isAbandoned) : $this->read($source, $isAbandoned);
        $earnedAt = $source->endedAt ?? $this->clock->now();

        $gains = [];
        if ($amount > 0) {
            $gains[] = $this->experienceGainDataModelFactory->buildForReading($source, self::READING_STAT, $amount, $earnedAt);
        }
        if (false === $isAbandoned) {
            $gains[] = $this->experienceGainDataModelFactory->buildForReading($source, self::FINISHING_BONUS_STAT, self::FINISHING_BONUS, $earnedAt);
        }

        return $gains;
    }

    private function read(ReadingDataModel $reading, bool $isAbandoned): int
    {
        return (true === $isAbandoned ? $reading->stoppedAtPosition ?? 0 : $reading->edition->pageCount ?? 0) * self::PER_PAGE;
    }

    private function heard(ReadingDataModel $reading, bool $isAbandoned): int
    {
        $duration = $reading->edition->durationMinutes ?? 0;
        $whole = null !== $reading->edition->pageCount
            ? intdiv($reading->edition->pageCount * self::PER_PAGE * self::AUDIO_SHARE, 100)
            : $duration * self::PER_MINUTE;

        if (false === $isAbandoned) {
            return $whole;
        }

        return $duration > 0 ? intdiv($whole * ($reading->stoppedAtPosition ?? 0), $duration) : 0;
    }
}
