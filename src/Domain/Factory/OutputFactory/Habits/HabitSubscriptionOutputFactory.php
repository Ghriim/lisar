<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Habits;

use App\Domain\DTO\DataModel\Habits\HabitDataModel;
use App\Domain\DTO\DataModel\Planning\HabitPlanningEntryDataModel;
use App\Domain\DTO\Output\Habits\HabitDataOutput;
use App\Domain\DTO\Output\Habits\HabitSubscriptionDataOutput;
use App\Domain\Factory\OutputFactory\Category\CategoryOutputFactory;
use App\Domain\Factory\OutputFactory\Planning\PlanningScheduleOutputFactory;
use App\Domain\Registry\Gamification\StatRegistry;

use function array_key_exists;
use function array_map;

final readonly class HabitSubscriptionOutputFactory
{
    public function __construct(
        private CategoryOutputFactory $categoryOutputFactory,
        private PlanningScheduleOutputFactory $scheduleOutputFactory,
    ) {
    }

    /**
     * @param list<HabitDataModel>                          $habits
     * @param array<int, list<HabitPlanningEntryDataModel>> $entriesByHabitId the habits the person actively keeps, by id, with their entries
     * @param array<int, HabitDataOutput>                   $keptByHabitId    the same habits' lines, by id
     *
     * @return list<HabitSubscriptionDataOutput>
     */
    public function buildMany(array $habits, array $entriesByHabitId, array $keptByHabitId): array
    {
        $outputs = [];
        foreach ($habits as $habit) {
            $id = $habit->id ?? 0;
            $outputs[] = array_key_exists($id, $entriesByHabitId)
                ? $this->buildOne($habit, $entriesByHabitId[$id], $keptByHabitId[$id] ?? null)
                : $this->buildOne($habit, null, null);
        }

        return $outputs;
    }

    /**
     * @param list<HabitPlanningEntryDataModel>|null $entries the habit's entries when it is kept, null when it is not
     * @param HabitDataOutput|null                   $kept    its line when it is kept, null when it is not
     */
    public function buildOne(HabitDataModel $habit, ?array $entries, ?HabitDataOutput $kept): HabitSubscriptionDataOutput
    {
        $output = new HabitSubscriptionDataOutput();
        $output->habitId = $habit->id ?? 0;
        $output->name = $habit->name;
        $output->sourceKind = $habit->sourceKind;
        $output->trackerKind = $habit->trackerKind;
        $output->trackerThreshold = $habit->trackerThreshold;
        $output->isSubscribed = null !== $entries;
        $output->kept = $kept;
        $output->stat = $habit->category->stat ?? StatRegistry::UNFILED;
        $output->schedules = array_map($this->scheduleOutputFactory->buildOne(...), $entries ?? []);
        $output->category = null === $habit->category
            ? null
            : $this->categoryOutputFactory->buildOne($habit->category);

        return $output;
    }
}
