<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Training;

/** One record — a kind, and its tier if it has one — with how it got where it is. */
final class PersonalBestRecordDataOutput
{
    public string $kind;

    public ?float $tier = null;

    /** The record itself: the latest time it was beaten. Null: there to win, not beaten yet. */
    public ?PersonalBestDataOutput $current = null;

    /**
     * Every time it was beaten, oldest first; the last is `current`. Empty while it is not.
     *
     * @var list<PersonalBestDataOutput>
     */
    public array $progression = [];
}
