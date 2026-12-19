<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\User\Admin;

/**
 * A back-office note. Never served to the account it is about.
 */
final class UserCommentDataOutput
{
    public int $id;

    public string $body;

    public int $authorId;

    public string $authorUsername;

    public ?string $createdAt = null;
}
