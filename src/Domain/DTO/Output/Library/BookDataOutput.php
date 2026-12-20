<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Library;

final class BookDataOutput
{
    public int $id;

    public string $title;

    /** @var list<AuthorDataOutput> in the cover's order */
    public array $authors = [];

    /** The genre it will earn by. */
    public ?GenreDataOutput $primaryGenre = null;

    /** @var list<GenreDataOutput> by name, never the primary one */
    public array $secondaryGenres = [];

    public ?SeriesDataOutput $series = null;

    /** Its volume in the series, from 1; null when not numbered. */
    public ?int $seriesNumber = null;

    /** @var list<EditionDataOutput> */
    public array $editions = [];
}
