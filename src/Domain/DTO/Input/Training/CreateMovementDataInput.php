<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Training;

use App\Domain\DTO\Input\DataInputInterface;
use App\Domain\Registry\Gamification\StatRegistry;
use Symfony\Component\Validator\Constraints as Assert;

use function in_array;

/**
 * A common movement an administrator adds. The shape rules are attributes; everything that needs
 * the database — the name is free, the family, the muscles and the equipments exist and are
 * available — is in the Workout constraints.
 */
final readonly class CreateMovementDataInput implements DataInputInterface
{
    /** How many decimals of the experience base are kept: the use case rounds to it. */
    public const int DECIMALS = 2;

    /**
     * @param list<int>    $secondaryMuscleIds
     * @param list<int>    $equipmentIds       none at all: done with the body's own weight
     * @param list<string> $secondaryStats     none, one or two physical stats
     */
    public function __construct(
        #[Assert\NotBlank(message: 'name_required')]
        #[Assert\Length(max: 128, maxMessage: 'name_too_long')]
        public string $name,

        public int $movementFamilyId,

        public int $primaryMuscleId,

        #[Assert\Length(max: 5000, maxMessage: 'description_too_long')]
        public ?string $description = null,

        #[Assert\Url(message: 'video_url_invalid', requireTld: true)]
        #[Assert\Length(max: 512, maxMessage: 'video_url_too_long')]
        public ?string $videoUrl = null,

        #[Assert\All([new Assert\Type(type: 'int', message: 'muscle_id_invalid')])]
        public array $secondaryMuscleIds = [],

        #[Assert\All([new Assert\Type(type: 'int', message: 'equipment_id_invalid')])]
        public array $equipmentIds = [],

        public bool $tracksReps = false,

        public bool $tracksWeight = false,

        public bool $tracksDuration = false,

        public bool $tracksDistance = false,

        public bool $isUnilateral = false,

        // Defaulted only so the field can come last: blank is refused.
        #[Assert\NotBlank(message: 'primary_stat_required')]
        #[Assert\Choice(choices: StatRegistry::PHYSICAL, message: 'primary_stat_invalid')]
        public string $primaryStat = '',

        #[Assert\Count(max: StatRegistry::MAX_SECONDARY_STATS, maxMessage: 'secondary_stats_too_many')]
        #[Assert\All([new Assert\Choice(choices: StatRegistry::PHYSICAL, message: 'secondary_stat_invalid')])]
        public array $secondaryStats = [],

        // What a set earns per unit of what it measures. Defaulted only so the field can come
        // last: absent is refused.
        #[Assert\NotNull(message: 'experience_base_required')]
        #[Assert\Range(notInRangeMessage: 'experience_base_invalid', min: 0.01, max: 1000)]
        public ?float $experienceBase = null,
    ) {
    }

    /** Trimmed; blank means none. */
    public function getDescription(): ?string
    {
        return self::blankToNull($this->description);
    }

    /** Trimmed; blank means none. */
    public function getVideoUrl(): ?string
    {
        return self::blankToNull($this->videoUrl);
    }

    /** @return list<int> de-duplicated */
    public function getSecondaryMuscleIds(): array
    {
        return self::unique($this->secondaryMuscleIds);
    }

    /** @return list<string> de-duplicated */
    public function getSecondaryStats(): array
    {
        return array_values(array_unique($this->secondaryStats));
    }

    /** @return list<int> de-duplicated */
    public function getEquipmentIds(): array
    {
        return self::unique($this->equipmentIds);
    }

    private static function blankToNull(?string $value): ?string
    {
        $trimmed = null === $value ? '' : trim($value);

        return '' === $trimmed ? null : $trimmed;
    }

    /**
     * @param list<int> $ids
     *
     * @return list<int>
     */
    private static function unique(array $ids): array
    {
        $unique = [];
        foreach ($ids as $id) {
            if (false === in_array($id, $unique, true)) {
                $unique[] = $id;
            }
        }

        return $unique;
    }
}
