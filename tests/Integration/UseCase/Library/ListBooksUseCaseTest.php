<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Input\Library\ListBooksDataInput;
use App\Domain\DTO\Output\Library\BookDataOutput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Validator\Library\ListBooksValidator;
use App\Fixtures\Library\BookFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\ListBooksUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ListBooksUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private ListBooksUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(ListBooksUseCase::class);
        $this->loadFixtures(BookFixtures::class);
    }

    public function testItListsTheWholeCatalogueByTitle(): void
    {
        $page = $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput());

        self::assertSame(6, $page->total);
        self::assertSame(
            ['Clean Code', 'Dune', 'L\'Étranger', 'Le Petit Prince', 'Sapiens : Une brève histoire de l\'humanité', 'Ulysse'],
            array_map(static fn (BookDataOutput $book): string => $book->title, $page->items),
        );
    }

    public function testItSearchesTheTitleAndTheAuthor(): void
    {
        self::assertSame(['Dune'], $this->titles('dun'));
        self::assertSame(['L\'Étranger'], $this->titles('camus'));
        self::assertSame([], $this->titles('100%'));
    }

    public function testItPaginates(): void
    {
        $page = $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput(page: 2, perPage: 4));

        self::assertSame([6, 2, 4], [$page->total, $page->page, $page->perPage]);
        self::assertSame(['Sapiens : Une brève histoire de l\'humanité', 'Ulysse'], array_map(static fn (BookDataOutput $book): string => $book->title, $page->items));
    }

    public function testItRefusesAPerPageAboveTheCap(): void
    {
        try {
            $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput(perPage: 101));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(ListBooksValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['perPage' => ['per_page_invalid']], $exception->violations);
        }
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $this->assertQueryCountAtMost(
            fn () => $this->anyCurrentUser(),
            fn ($currentUser) => $this->useCase->execute($currentUser, new ListBooksDataInput('du')),
            // The page, and its count.
            max: 2,
        );
    }

    /** @return list<string> */
    private function titles(string $search): array
    {
        return array_map(static fn (BookDataOutput $book): string => $book->title, $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput($search))->items);
    }
}
