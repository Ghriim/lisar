<?php

declare(strict_types=1);

namespace App\Domain\Evaluator\Gamification;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Gateway\Provider\Gamification\ExperienceGainProviderGateway;
use App\Domain\Registry\Gamification\StatRegistry;

use function min;

/**
 * What a calculation of mental arithmetic answered right earns, and where: by its session's level
 * — 2, 4, 7, 12, 20 —, to Esprit. Mental arithmetic earns DAILY_CEILING a day at most, the day it
 * is answered on: the answer that reaches it earns what is left below it, those past it nothing.
 * A wrong answer earns nothing.
 *
 * Its figures are public: the mental arithmetic screen shows what a level earns and the ceiling,
 * from here rather than from a copy.
 *
 * @implements XpEvaluatorInterface<ArithmeticQuestionDataModel>
 */
final readonly class ArithmeticXpEvaluator implements XpEvaluatorInterface
{
    public const array AMOUNT_BY_LEVEL = [1 => 2, 2 => 4, 3 => 7, 4 => 12, 5 => 20];

    public const int DAILY_CEILING = 1000;

    public function __construct(
        private ExperienceGainDataModelFactory $experienceGainDataModelFactory,
        private ExperienceGainProviderGateway $experienceGainProviderGateway,
        private DayClockContractGateway $clock,
    ) {
    }

    public function evaluate(DataModelInterface $source): array
    {
        if (true !== $source->isRight) {
            return [];
        }

        $earnedAt = $source->answeredAt ?? $this->clock->now();
        $day = $this->clock->inDisplayZone($earnedAt)->setTime(0, 0);
        $earnedThatDay = $this->experienceGainProviderGateway->sumArithmeticForOwnerBetween(
            $source->session->owner,
            $this->clock->asStoredInstant($day),
            $this->clock->asStoredInstant($day->modify('+1 day')),
        );

        $amount = min(self::AMOUNT_BY_LEVEL[$source->session->level] ?? 0, self::DAILY_CEILING - $earnedThatDay);
        if ($amount <= 0) {
            return [];
        }

        return [$this->experienceGainDataModelFactory->buildForArithmeticQuestion($source, StatRegistry::SPIRIT, $amount, $earnedAt)];
    }
}
