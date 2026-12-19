<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Library;

final class EditionDataOutput
{
    public int $id;

    public ?PublisherDataOutput $publisher = null;

    /** ISBN-13, digits only. */
    public ?string $isbn = null;

    public int $pageCount;

    public ?string $coverUrl = null;
}
