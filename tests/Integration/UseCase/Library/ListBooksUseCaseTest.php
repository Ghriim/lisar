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

        self::assertSame(8, $page->total);
        self::assertSame(
            ['Clean Code', 'De bons présages', 'Dune', 'L\'Étranger', 'Le Bruit des pages', 'Le Petit Prince', 'Sapiens : Une brève histoire de l\'humanité', 'Ulysse'],
            array_map(static fn (BookDataOutput $book): string => $book->title, $page->items),
        );
    }

    public function testItSearchesTheTitleAnAuthorAndAnIsbn(): void
    {
        self::assertSame(['Dune'], $this->titles('dun'));
        self::assertSame(['L\'Étranger'], $this->titles('camus'));
        // The second author too, and the book once though it has two editions.
        self::assertSame(['De bons présages'], $this->titles('gaiman'));
        self::assertSame(['L\'Étranger'], $this->titles('978207036'));
        // A narrator, and an ASIN.
        self::assertSame(['Dune', 'Le Bruit des pages'], $this->titles('lavoix'));
        self::assertSame(['Le Bruit des pages'], $this->titles('B0LISAR003'));
        self::assertSame([], $this->titles('100%'));
    }

    public function testABookComesWithItsAuthorsInOrderAndItsEditions(): void
    {
        $book = $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput('présages'))->items[0];

        self::assertSame(['Terry Pratchett', 'Neil Gaiman'], array_map(static fn ($author): string => $author->name, $book->authors));
        self::assertSame(
            [['print', 'J\'ai lu', 416, null, []], ['audio', 'Audiolib', 416, 750, ['Inès Ondes', 'Marc Timbre']]],
            array_map(static fn ($edition): array => [
                $edition->format,
                $edition->publisher?->name,
                $edition->pageCount,
                $edition->durationMinutes,
                array_map(static fn ($narrator): string => $narrator->name, $edition->narrators),
            ], $book->editions),
        );
        self::assertCount(3, $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput('dune'))->items[0]->editions);
    }

    public function testABookComesWithItsGenresItsSeriesAndItsEditionsCollections(): void
    {
        $dune = $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput('dune'))->items[0];
        self::assertSame(
            ['Science-fiction', ['Aventure'], 'Le Cycle de Dune', 1],
            [$dune->primaryGenre?->name, array_map(static fn ($genre): string => $genre->name, $dune->secondaryGenres), $dune->series?->name, $dune->seriesNumber],
        );

        // The secondary genres by name; no series.
        $littlePrince = $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput('petit prince'))->items[0];
        self::assertSame(
            ['Conte', ['Jeunesse', 'Philosophie'], null, null],
            [$littlePrince->primaryGenre?->name, array_map(static fn ($genre): string => $genre->name, $littlePrince->secondaryGenres), $littlePrince->series, $littlePrince->seriesNumber],
        );
        // A collection not numbered.
        self::assertSame(['Folio Junior', null], [$littlePrince->editions[0]->collection?->name, $littlePrince->editions[0]->collectionNumber]);

        // One edition in a numbered collection, the other in none.
        $theStranger = $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput('camus'))->items[0];
        self::assertSame(
            [['Folio', 2], [null, null]],
            array_map(static fn ($edition): array => [$edition->collection?->name, $edition->collectionNumber], $theStranger->editions),
        );

        // No genre known.
        $theSoundOfPages = $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput('bruit'))->items[0];
        self::assertSame([null, []], [$theSoundOfPages->primaryGenre, $theSoundOfPages->secondaryGenres]);
    }

    /** A book comes with its summary when the catalogue has one, null otherwise. */
    public function testABookComesWithItsSummary(): void
    {
        $dune = $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput('dune'))->items[0];
        self::assertStringStartsWith('Sur Arrakis', (string) $dune->summary);

        $theSoundOfPages = $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput('bruit'))->items[0];
        self::assertNull($theSoundOfPages->summary);
    }

    public function testItPaginates(): void
    {
        $page = $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput(page: 2, perPage: 4));

        self::assertSame([8, 2, 4], [$page->total, $page->page, $page->perPage]);
        self::assertSame(['Le Bruit des pages', 'Le Petit Prince', 'Sapiens : Une brève histoire de l\'humanité', 'Ulysse'], array_map(static fn (BookDataOutput $book): string => $book->title, $page->items));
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
            // The page's books, then the books with everything they are shown with, then the count.
            max: 3,
        );
    }

    /** @return list<string> */
    private function titles(string $search): array
    {
        return array_map(static fn (BookDataOutput $book): string => $book->title, $this->useCase->execute($this->anyCurrentUser(), new ListBooksDataInput($search))->items);
    }
}
