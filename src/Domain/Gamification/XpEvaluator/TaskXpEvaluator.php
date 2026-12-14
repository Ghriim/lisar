<?php

declare(strict_types=1);

namespace App\Domain\Gamification\XpEvaluator;

use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\DTO\DataModel\Todo\TaskDataModel;
use App\Domain\Factory\DataModelFactory\Gamification\ExperienceGainDataModelFactory;
use App\Domain\Gateway\Contract\DayClockContractGateway;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Registry\Todo\TaskPriorityRegistry;

/**
 * What a done task earns, and where: by its priority — 20 low, 30 normal, 50 high — to its
 * category's stat, Volonté when it is filed in none. A subtask earns the same way, by its own
 * priority and category, and its parent still earns in full when closed. A task not done yet is
 * answered too — what it would earn, which its line shows — as earned now.
 *
 * @implements XpEvaluatorInterface<TaskDataModel>
 */
final readonly class TaskXpEvaluator implements XpEvaluatorInterface
{
    private const array AMOUNT_BY_PRIORITY = [
        TaskPriorityRegistry::LOW => 20,
        TaskPriorityRegistry::NORMAL => 30,
        TaskPriorityRegistry::HIGH => 50,
    ];

    public function __construct(
        private ExperienceGainDataModelFactory $experienceGainDataModelFactory,
        private DayClockContractGateway $clock,
    ) {
    }

    public function evaluate(DataModelInterface $source): array
    {
        return [
            $this->experienceGainDataModelFactory->buildForTask(
                $source,
                $source->category->stat ?? StatRegistry::UNFILED,
                self::AMOUNT_BY_PRIORITY[$source->priority] ?? self::AMOUNT_BY_PRIORITY[TaskPriorityRegistry::DEFAULT],
                $source->completedAt ?? $this->clock->now(),
            ),
        ];
    }
}
