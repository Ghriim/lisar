<?php

declare(strict_types=1);

namespace App\Domain\DTO\Input\Library;

use App\Domain\DTO\Input\DataInputInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Every shelf a book of the library is on, as a whole: those left out, it comes off; empty, it is
 * on none. ShelvesOfOwnerConstraint holds the list against the person's shelves.
 */
final readonly class UpdateUserBookShelvesDataInput implements DataInputInterface
{
    /**
     * @param list<int> $shelfIds
     */
    public function __construct(
        #[Assert\All([new Assert\Type(type: 'int', message: 'shelf_invalid')])]
        public array $shelfIds = [],
    ) {
    }
}
