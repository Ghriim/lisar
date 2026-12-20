<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Library;

use App\Domain\DTO\Input\DataInputInterface;
use Symfony\Component\Validator\Constraints as Assert;

/** A shelf the person creates for themselves, empty: books are put on it from their window. The name is trimmed. */
final readonly class CreateShelfDataInput implements DataInputInterface
{
    public function __construct(
        #[Assert\NotBlank(message: 'name_required', normalizer: 'trim')]
        // Upper bound imposed by the column, not a business rule.
        #[Assert\Length(max: 50, maxMessage: 'name_too_long', normalizer: 'trim')]
        public string $name = '',
    ) {
    }
}
