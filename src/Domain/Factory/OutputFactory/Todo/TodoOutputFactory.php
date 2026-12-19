<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Todo;

use App\Domain\DataTransformer\DateDataTransformer;
use App\Domain\DTO\DataModel\Todo\TodoDataModel;
use App\Domain\DTO\Output\Todo\TodoDataOutput;

final readonly class TodoOutputFactory
{
    /**
     * @param TodoDataModel[] $todos
     *
     * @return list<TodoDataOutput>
     */
    public function buildMany(array $todos): array
    {
        $outputs = [];
        foreach ($todos as $todo) {
            $outputs[] = $this->buildOne($todo);
        }

        return $outputs;
    }

    public function buildOne(TodoDataModel $todo): TodoDataOutput
    {
        $output = new TodoDataOutput();
        $output->id = (int) $todo->id;
        $output->title = $todo->title;
        $output->status = $todo->status;
        $output->isDefault = $todo->isDefault;
        $output->createdAt = DateDataTransformer::dateToString($todo->createdAt);
        $output->updatedAt = DateDataTransformer::dateToString($todo->updatedAt);

        return $output;
    }
}
