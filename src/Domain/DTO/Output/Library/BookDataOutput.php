<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Library;

final class BookDataOutput
{
    public int $id;

    public string $title;

    public string $author;

    public int $pageCount;

    public ?string $coverUrl = null;
}
