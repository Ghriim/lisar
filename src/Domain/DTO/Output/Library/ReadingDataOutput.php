<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Library;

final class ReadingDataOutput
{
    public int $id;

    public BookDataOutput $book;

    /** One of ReadingStatusRegistry. */
    public string $status;

    /** Where the person is, while « En cours »; null until they say. */
    public ?int $currentPage = null;

    /** Where it stopped, when « Abandonné ». */
    public ?int $stoppedAtPage = null;

    public ?string $startedAt = null;

    /** When it was read or abandoned. */
    public ?string $endedAt = null;

    /** What it earned, ended; what finishing it would earn, open. */
    public int $experience;

    public ?string $createdAt = null;

    public ?string $updatedAt = null;
}
