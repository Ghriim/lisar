<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Library;

use App\Domain\DTO\Input\DataInputInterface;
use Symfony\Component\Validator\Constraints as Assert;

/** A shelf of the person's, renamed: its books stay on it. The name is trimmed. */
final readonly class UpdateShelfDataInput implements DataInputInterface
{
    public function __construct(
        #[Assert\NotBlank(message: 'name_required', normalizer: 'trim')]
        // Upper bound imposed by the column, not a business rule.
        #[Assert\Length(max: 50, maxMessage: 'name_too_long', normalizer: 'trim')]
        public string $name = '',
    ) {
    }
}
