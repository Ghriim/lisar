<?php

declare(strict_types=1);

namespace App\Domain\Registry\Library;

/**
 * What an edition is: on paper, measured in pages, or audio, measured in minutes. A reading's
 * position and stopping point are in its edition's unit.
 */
interface EditionFormatRegistry
{
    public const string PRINT = 'print';
    public const string AUDIO = 'audio';

    public const array ALL = [self::PRINT, self::AUDIO];
}
