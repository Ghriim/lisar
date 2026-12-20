<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Arithmetic;

use App\Domain\DTO\Input\DataInputInterface;
use App\Domain\Registry\Arithmetic\ArithmeticLevelRegistry;
use Symfony\Component\Validator\Constraints as Assert;

/** Starting a session of mental arithmetic, at a level already open. */
final readonly class CreateArithmeticSessionDataInput implements DataInputInterface
{
    public function __construct(
        #[Assert\NotNull(message: 'level_required')]
        #[Assert\Choice(choices: ArithmeticLevelRegistry::ALL, message: 'level_invalid')]
        public ?int $level = null,
    ) {
    }
}
