<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Library;

use App\Domain\DTO\Input\DataInputInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Searching the book catalogue: the search and the pagination, all optional.
 */
final readonly class ListBooksDataInput implements DataInputInterface
{
    public const int DEFAULT_PER_PAGE = 25;
    public const int MAX_PER_PAGE = 100;

    public function __construct(
        // Matched against the title and the author.
        #[Assert\Length(max: 255, maxMessage: 'search_too_long')]
        public ?string $search = null,

        #[Assert\Positive(message: 'page_invalid')]
        public int $page = 1,

        // Capped so that one call cannot ask for the whole catalogue.
        #[Assert\Range(min: 1, max: self::MAX_PER_PAGE, notInRangeMessage: 'per_page_invalid')]
        public int $perPage = self::DEFAULT_PER_PAGE,
    ) {
    }
}
