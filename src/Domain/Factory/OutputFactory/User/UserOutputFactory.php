<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\User;

use App\Domain\DataTransformer\DateDataTransformer;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Output\PaginatedListDataOutput;
use App\Domain\DTO\Output\User\UserDataOutput;

final readonly class UserOutputFactory
{
    /**
     * @param UserDataModel[] $users
     *
     * @return list<UserDataOutput>
     */
    public function buildMany(array $users): array
    {
        $outputs = [];
        foreach ($users as $user) {
            $outputs[] = $this->buildOne($user);
        }

        return $outputs;
    }

    public function buildOne(UserDataModel $user): UserDataOutput
    {
        $output = new UserDataOutput();
        $output->id = (int) $user->id;
        $output->username = $user->username;
        $output->email = $user->email;
        $output->avatar = $user->avatar;
        $output->isActive = $user->isActive;
        $output->role = $user->role;
        $output->lastSignedInAt = DateDataTransformer::dateToString($user->lastSignedInAt);
        $output->createdAt = DateDataTransformer::dateToString($user->createdAt);
        $output->updatedAt = DateDataTransformer::dateToString($user->updatedAt);

        return $output;
    }

    /**
     * @param UserDataModel[] $users
     *
     * @return PaginatedListDataOutput<UserDataOutput>
     */
    public function buildPaginated(array $users, int $total, int $page, int $perPage): PaginatedListDataOutput
    {
        /** @var PaginatedListDataOutput<UserDataOutput> $output */
        $output = new PaginatedListDataOutput();
        $output->items = $this->buildMany($users);
        $output->total = $total;
        $output->page = $page;
        $output->perPage = $perPage;

        return $output;
    }
}
