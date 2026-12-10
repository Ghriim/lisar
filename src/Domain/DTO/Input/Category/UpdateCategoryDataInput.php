<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Category;

use App\Domain\DTO\Input\DataInputInterface;
use App\Domain\Registry\Gamification\StatRegistry;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class UpdateCategoryDataInput implements DataInputInterface
{
    public function __construct(
        #[Assert\NotBlank(message: 'label_required')]
        #[Assert\Length(max: 32, maxMessage: 'label_too_long')]
        public string $label,
        // The stat what is done in the category feeds: any of the six.
        #[Assert\Choice(choices: StatRegistry::ALL, message: 'stat_unknown')]
        public string $stat,
    ) {
    }
}
