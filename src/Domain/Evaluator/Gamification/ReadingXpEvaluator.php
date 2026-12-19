<?php

declare(strict_types=1);

namespace App\Domain\Evaluator\Gamification;

use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Registry\Library\ReadingStatusRegistry;

/**
 * What an ended reading earns, and where: 10 per page read to Intelligence — every page of the
 * book when it is read, the pages up to its stopping page when it is abandoned — and, read to the
 * end, 100 to Volonté for finishing what was started. One base for every book: a base per genre
 * may come.
 *
 * A reading still open is answered as read now: what finishing it would earn.
 *
 * @implements XpEvaluatorInterface<ReadingDataModel>
 */
final readonly class ReadingXpEvaluator implements XpEvaluatorInterface
{
    public const int PER_PAGE = 10;

    public const int FINISHING_BONUS = 100;

    private const string PAGES_STAT = StatRegistry::INTELLIGENCE;

    private const string FINISHING_BONUS_STAT = StatRegistry::WILLPOWER;

    public function __construct(
        private ExperienceGainDataModelFactory $experienceGainDataModelFactory,
        private DayClockContractGateway $clock,
    ) {
    }

    public function evaluate(DataModelInterface $source): array
    {
        $isAbandoned = ReadingStatusRegistry::ABANDONED === $source->status;
        $pagesRead = true === $isAbandoned ? $source->stoppedAtPage ?? 0 : $source->book->pageCount;
        $earnedAt = $source->endedAt ?? $this->clock->now();

        $gains = [];
        if ($pagesRead > 0) {
            $gains[] = $this->experienceGainDataModelFactory->buildForReading($source, self::PAGES_STAT, $pagesRead * self::PER_PAGE, $earnedAt);
        }
        if (false === $isAbandoned) {
            $gains[] = $this->experienceGainDataModelFactory->buildForReading($source, self::FINISHING_BONUS_STAT, self::FINISHING_BONUS, $earnedAt);
        }

        return $gains;
    }
}
