<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Arithmetic;

use App\Domain\DTO\Input\DataInputInterface;
use Symfony\Component\Validator\Constraints as Assert;

/** The answer to a calculation: a number, a decimal one at level 5 — the website turns « 3,5 » into 3.5. */
final readonly class UpdateArithmeticQuestionDataInput implements DataInputInterface
{
    public function __construct(
        #[Assert\NotNull(message: 'answer_required')]
        #[Assert\Range(min: 0, max: 100_000, notInRangeMessage: 'answer_invalid')]
        public ?float $answer = null,
    ) {
    }
}
