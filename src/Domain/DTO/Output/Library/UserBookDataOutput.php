<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Library;

/** A book of the person's library: the book, the edition they own or want, what they say of it, its shelves, their readings. */
final class UserBookDataOutput
{
    public int $id;

    /** With every edition, for the person to change theirs. */
    public BookDataOutput $book;

    /** The one owned: its pages measure the readings. */
    public EditionDataOutput $edition;

    /** From 1 to 10. */
    public ?int $rating = null;

    public ?string $review = null;

    /** @var list<ShelfDataOutput> the shelves it is on, by name */
    public array $shelves = [];

    /** @var list<ReadingDataOutput> one or more, the latest first: its tab is its open one's status, or else its latest's */
    public array $readings = [];

    public ?string $createdAt = null;

    public ?string $updatedAt = null;
}
