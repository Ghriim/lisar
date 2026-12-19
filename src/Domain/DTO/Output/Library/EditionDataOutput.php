<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Library;

final class EditionDataOutput
{
    public int $id;

    /** One of EditionFormatRegistry: print, measured in pages; audio, in minutes. */
    public string $format;

    public ?PublisherDataOutput $publisher = null;

    /** ISBN-13, digits only. */
    public ?string $isbn = null;

    /** Amazon's identifier, which the audio catalogues go by. */
    public ?string $asin = null;

    /** A print edition's length; an audio one's theoretical pages, what it earns by, not to be shown. */
    public ?int $pageCount = null;

    /** An audio edition's length. */
    public ?int $durationMinutes = null;

    /** @var list<NarratorDataOutput> an audio edition's, in the credits' order */
    public array $narrators = [];

    public ?string $coverUrl = null;
}
