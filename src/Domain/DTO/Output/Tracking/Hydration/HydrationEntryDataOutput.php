<?php

declare(strict_types=1);

namespace App\Domain\DTO\Output\Tracking\Hydration;

final class HydrationEntryDataOutput
{
    public int $id;

    public int $volumeInMillilitres;

    public ?string $recordedAt = null;
}
