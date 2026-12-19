<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Library;

final class ReadingDataOutput
{
    public int $id;

    /** The edition it is read in: the one owned while open, the one it was read in once ended. */
    public int $editionId;

    /** One of ReadingStatusRegistry. */
    public string $status;

    /** Where the person is, while « En cours », in its edition's unit — a page, or a minute; null until they say. */
    public ?int $currentPosition = null;

    /** Where it stopped, when « Abandonné », in its edition's unit. */
    public ?int $stoppedAtPosition = null;

    public ?string $startedAt = null;

    /** When it was read or abandoned. */
    public ?string $endedAt = null;

    /** What it earned, ended; what finishing it would earn, open. */
    public int $experience;

    public ?string $createdAt = null;

    public ?string $updatedAt = null;
}
