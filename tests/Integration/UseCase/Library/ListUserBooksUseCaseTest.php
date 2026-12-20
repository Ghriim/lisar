<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\CreateUserBookDataInput;
use App\Domain\DTO\Output\Library\ReadingDataOutput;
use App\Domain\DTO\Output\Library\UserBookDataOutput;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Fixtures\Library\BookFixtures;
use App\Fixtures\Library\ReadingFixtures;
use App\Fixtures\Library\ShelfFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\CreateUserBookUseCase;
use App\UseCase\Library\ListUserBooksUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ListUserBooksUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private ListUserBooksUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(ListUserBooksUseCase::class);
        $this->loadFixtures(ShelfFixtures::class);
    }

    /** Hers only, by the latest thing that happened to each book: added today, started, ended. */
    public function testItListsTheCallersWholeLibraryLatestFirst(): void
    {
        $userBooks = $this->useCase->execute($this->alice());

        self::assertSame(
            [
                ['Le Bruit des pages', [[ReadingStatusRegistry::WISHLIST, 1300]]],
                ['Sapiens : Une brève histoire de l\'humanité', [[ReadingStatusRegistry::TO_READ, 5120 + 100]]],
                // Listened to now, read on paper before: 416 pages.
                ['De bons présages', [[ReadingStatusRegistry::READING, 3328 + 100], [ReadingStatusRegistry::READ, 4160 + 100]]],
                ['Dune', [[ReadingStatusRegistry::READING, 7120 + 100]]],
                ['L\'Étranger', [[ReadingStatusRegistry::READ, 1860 + 100], [ReadingStatusRegistry::READ, 1860 + 100]]],
                ['Ulysse', [[ReadingStatusRegistry::ABANDONED, 1500]]],
            ],
            array_map(static fn (UserBookDataOutput $userBook): array => [
                $userBook->book->title,
                array_map(static fn (ReadingDataOutput $reading): array => [$reading->status, $reading->experience], $userBook->readings),
            ], $userBooks),
        );
    }

    public function testABookComesWithItsReadingsEditionsAndWhatThePersonSaysOfIt(): void
    {
        $theStranger = $this->useCase->execute($this->alice())[4];

        self::assertSame(['Albert Camus'], array_map(static fn ($author): string => $author->name, $theStranger->book->authors));
        self::assertSame(2, count($theStranger->book->editions));
        self::assertSame(
            [$this->editionId(BookFixtures::THE_STRANGER_FOLIO), $this->editionId(BookFixtures::THE_STRANGER_FOLIO)],
            array_map(static fn (ReadingDataOutput $reading): int => $reading->editionId, $theStranger->readings),
        );
        self::assertSame([9, 'Sec, lumineux, et cette dernière page.'], [$theStranger->rating, $theStranger->review]);
        self::assertSame([$this->readingId(ReadingFixtures::ALICE_READ), $this->readingId(ReadingFixtures::ALICE_READ_BEFORE)], array_map(static fn (ReadingDataOutput $reading): int => $reading->id, $theStranger->readings));
        // On two shelves, by name.
        self::assertSame(['Classiques', 'Vacances 2027'], array_map(static fn ($shelf): string => $shelf->name, $theStranger->shelves));
    }

    public function testSomeoneWithNoLibraryGetsNothing(): void
    {
        self::assertSame([], $this->useCase->execute($this->admin()));
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $this->assertQueryCountAtMost(
            fn () => $this->alice(),
            fn (UserDataModel $currentUser) => $this->useCase->execute($currentUser),
            // The library books with everything they show.
            max: 1,
        );
    }

    public function testItsQueryCountDoesNotGrowWithTheLibrary(): void
    {
        [$fewer, $more] = $this->assertQueryCountDoesNotGrow(
            fn () => $this->alice(),
            fn (UserDataModel $currentUser) => $this->useCase->execute($currentUser),
            function (): void {
                foreach ([[BookFixtures::CLEAN_CODE, BookFixtures::CLEAN_CODE_PEARSON], [BookFixtures::THE_LITTLE_PRINCE, BookFixtures::THE_LITTLE_PRINCE_FOLIO]] as [$book, $edition]) {
                    self::getContainer()->get(CreateUserBookUseCase::class)->execute(
                        $this->alice(),
                        new CreateUserBookDataInput($this->bookId($book), $this->editionId($edition), ReadingStatusRegistry::TO_READ),
                    );
                }
            },
        );

        self::assertCount(count($fewer) + 2, $more);
    }
}
