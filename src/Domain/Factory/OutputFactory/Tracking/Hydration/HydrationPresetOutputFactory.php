<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Tracking\Hydration;

use App\Domain\DTO\DataModel\Tracking\HydrationPresetDataModel;
use App\Domain\DTO\Output\Tracking\Hydration\HydrationPresetDataOutput;

final readonly class HydrationPresetOutputFactory
{
    /**
     * @param HydrationPresetDataModel[] $presets
     *
     * @return list<HydrationPresetDataOutput>
     */
    public function buildMany(array $presets): array
    {
        $outputs = [];
        foreach ($presets as $preset) {
            $outputs[] = $this->buildOne($preset);
        }

        return $outputs;
    }

    public function buildOne(HydrationPresetDataModel $preset): HydrationPresetDataOutput
    {
        $output = new HydrationPresetDataOutput();
        $output->id = (int) $preset->id;
        $output->icon = $preset->icon;
        $output->volumeInMillilitres = $preset->volumeInMillilitres;

        return $output;
    }
}
