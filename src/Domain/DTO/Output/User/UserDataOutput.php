<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\User;

/**
 * The account as its owner sees it. It never carries anything about identities: no hash, no
 * provider, nothing that would hint at how the account signs in.
 */
final class UserDataOutput
{
    public int $id;

    public string $username;

    public string $email;

    public ?string $avatar = null;

    public bool $isActive;

    /** One of UserRoleRegistry. Shown to the account itself, and to the back-office. */
    public string $role;

    public ?string $lastSignedInAt = null;

    public ?string $createdAt = null;

    public ?string $updatedAt = null;
}
