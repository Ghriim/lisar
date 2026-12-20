<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Library;

/** One of the person's shelves. How many books it holds is counted from the library, which the page has whole. */
final class ShelfDataOutput
{
    public int $id;

    public string $name;
}
