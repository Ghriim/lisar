<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Library;

use App\Domain\DTO\Input\DataInputInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * What the person says of a book of their library, as a whole: the edition owned, always; the
 * rating and the review, null to leave them blank.
 */
final readonly class UpdateUserBookDataInput implements DataInputInterface
{
    public function __construct(
        #[Assert\NotNull(message: 'edition_required')]
        #[Assert\Positive(message: 'edition_invalid')]
        public ?int $editionId = null,

        #[Assert\Range(notInRangeMessage: 'rating_invalid', min: 1, max: 10)]
        public ?int $rating = null,

        // Upper bound so that one call cannot fill the column with a novel; not a business rule.
        #[Assert\Length(max: 20000, maxMessage: 'review_too_long')]
        public ?string $review = null,
    ) {
    }
}
