<?php

declare(strict_types=1);

namespace App\Domain\Registry\Library;

/**
 * Where a reading stands. It starts « Envie » — the book is wanted, not owned yet —, « À lire » or
 * « En cours », and ends « Lu » or « Abandonné » — which is when it earns.
 */
interface ReadingStatusRegistry
{
    public const string WISHLIST = 'wishlist';
    public const string TO_READ = 'to_read';
    public const string READING = 'reading';
    public const string READ = 'read';
    public const string ABANDONED = 'abandoned';

    public const array ALL = [self::WISHLIST, self::TO_READ, self::READING, self::READ, self::ABANDONED];

    /** Not ended yet: a book cannot be added twice while one of these is open. */
    public const array OPEN = [self::WISHLIST, self::TO_READ, self::READING];

    /** In hand and not ended: what a reading is finished or given up from, and what reading again starts as. */
    public const array IN_HAND = [self::TO_READ, self::READING];

    /** Ended: what it earned is in. */
    public const array ENDED = [self::READ, self::ABANDONED];
}
