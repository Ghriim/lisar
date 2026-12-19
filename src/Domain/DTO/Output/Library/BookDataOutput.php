<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Library;

final class BookDataOutput
{
    public int $id;

    public string $title;

    /** @var list<AuthorDataOutput> in the cover's order */
    public array $authors = [];

    /** @var list<EditionDataOutput> */
    public array $editions = [];
}
