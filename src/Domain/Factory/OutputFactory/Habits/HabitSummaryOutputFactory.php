<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Habits;

use App\Domain\DTO\DataModel\Habits\HabitSubscriptionDataModel;
use App\Domain\DTO\Output\Habits\HabitSummaryDataOutput;
use App\Domain\Factory\OutputFactory\Category\CategoryOutputFactory;

use function array_map;

final readonly class HabitSummaryOutputFactory
{
    public function __construct(private CategoryOutputFactory $categoryOutputFactory)
    {
    }

    /**
     * @param list<HabitSubscriptionDataModel> $subscriptions
     *
     * @return list<HabitSummaryDataOutput>
     */
    public function buildMany(array $subscriptions): array
    {
        return array_map($this->buildOne(...), $subscriptions);
    }

    public function buildOne(HabitSubscriptionDataModel $subscription): HabitSummaryDataOutput
    {
        $habit = $subscription->habit;

        $output = new HabitSummaryDataOutput();
        $output->habitId = $habit->id ?? 0;
        $output->name = $habit->name;
        $output->category = null === $habit->category
            ? null
            : $this->categoryOutputFactory->buildOne($habit->category);

        return $output;
    }
}
