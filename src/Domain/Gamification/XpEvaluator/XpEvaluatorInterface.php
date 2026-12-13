<?php

declare(strict_types=1);

namespace App\Domain\Gamification\XpEvaluator;

use App\Domain\DTO\DataModel\DataModelInterface;
use App\Domain\DTO\DataModel\Gamification\ExperienceGainDataModel;

/**
 * What a thing that earns experience earns, and where — the one place where experience is worked
 * out, one evaluator per kind of source. It decides how much and to which stat, never whether the
 * write earns at all: that is the event handler's call.
 *
 * @template T of DataModelInterface
 */
interface XpEvaluatorInterface
{
    /**
     * @param T $source
     *
     * @return list<ExperienceGainDataModel> built, not persisted; empty when the source earns nothing
     */
    public function evaluate(DataModelInterface $source): array;
}
