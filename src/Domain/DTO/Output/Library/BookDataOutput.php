<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Library;

final class BookDataOutput
{
    public int $id;

    public string $title;

    /** What the book is about, as the book APIs give it; null with none. */
    public ?string $summary = null;

    /** @var list<AuthorDataOutput> in the cover's order */
    public array $authors = [];

    /** The genre it will earn by. */
    public ?GenreDataOutput $primaryGenre = null;

    /** @var list<GenreDataOutput> by name, never the primary one */
    public array $secondaryGenres = [];

    public ?SeriesDataOutput $series = null;

    /** Its volume in the series, from 1; null when not numbered. */
    public ?int $seriesNumber = null;

    /** The community's rating: the average of its readers' ratings, from 1 to 10, to one decimal; null with none. */
    public ?float $ratingAverage = null;

    /** How many readers rated it. */
    public int $ratingCount = 0;

    /** @var list<EditionDataOutput> */
    public array $editions = [];
}
