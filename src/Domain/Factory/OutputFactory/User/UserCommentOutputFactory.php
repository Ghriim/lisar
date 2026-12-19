<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\User;

use App\Domain\DataTransformer\DateDataTransformer;
use App\Domain\DTO\DataModel\User\UserCommentDataModel;
use App\Domain\DTO\Output\User\Admin\UserCommentDataOutput;

final readonly class UserCommentOutputFactory
{
    /**
     * @param UserCommentDataModel[] $comments
     *
     * @return list<UserCommentDataOutput>
     */
    public function buildMany(array $comments): array
    {
        $outputs = [];
        foreach ($comments as $comment) {
            $outputs[] = $this->buildOne($comment);
        }

        return $outputs;
    }

    public function buildOne(UserCommentDataModel $comment): UserCommentDataOutput
    {
        $output = new UserCommentDataOutput();
        $output->id = (int) $comment->id;
        $output->body = $comment->body;
        $output->authorId = (int) $comment->author->id;
        $output->authorUsername = $comment->author->username;
        $output->createdAt = DateDataTransformer::dateToString($comment->createdAt);

        return $output;
    }
}
