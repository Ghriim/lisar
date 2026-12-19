<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Habits;

use App\Domain\DTO\DataModel\Habits\HabitDataModel;
use App\Domain\DTO\Output\Habits\HabitAdminDataOutput;
use App\Domain\Factory\OutputFactory\Category\CategoryOutputFactory;

final readonly class HabitAdminOutputFactory
{
    public function __construct(
        private CategoryOutputFactory $categoryOutputFactory,
    ) {
    }

    /**
     * @param list<HabitDataModel> $habits
     *
     * @return list<HabitAdminDataOutput>
     */
    public function buildMany(array $habits): array
    {
        $outputs = [];
        foreach ($habits as $habit) {
            $outputs[] = $this->buildOne($habit);
        }

        return $outputs;
    }

    public function buildOne(HabitDataModel $habit): HabitAdminDataOutput
    {
        $output = new HabitAdminDataOutput();
        $output->id = (int) $habit->id;
        $output->name = $habit->name;
        $output->sourceKind = $habit->sourceKind;
        $output->trackerKind = $habit->trackerKind;
        $output->trackerThreshold = $habit->trackerThreshold;
        $output->category = null === $habit->category
            ? null
            : $this->categoryOutputFactory->buildOne($habit->category);
        $output->isActive = $habit->isActive;

        return $output;
    }
}
