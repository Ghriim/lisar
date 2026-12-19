<?php

declare(strict_types=1);

namespace App\Domain\Registry\Library;

/**
 * Where a reading stands. It starts « À lire » or « En cours », and ends « Lu » or « Abandonné »
 * — which is when it earns.
 */
interface ReadingStatusRegistry
{
    public const string TO_READ = 'to_read';
    public const string READING = 'reading';
    public const string READ = 'read';
    public const string ABANDONED = 'abandoned';

    public const array ALL = [self::TO_READ, self::READING, self::READ, self::ABANDONED];

    /** Not ended yet: a book cannot be added twice while one of these is open. */
    public const array OPEN = [self::TO_READ, self::READING];

    /** Ended: what it earned is in. */
    public const array ENDED = [self::READ, self::ABANDONED];
}
