<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\CreateReadingDataInput;
use App\Domain\DTO\Output\Library\ReadingDataOutput;
use App\Domain\Factory\DataModelFactory\Library\BookDataModelFactory;
use App\Domain\Gateway\Persister\Library\BookPersisterGateway;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Fixtures\Library\ReadingFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\CreateReadingUseCase;
use App\UseCase\Library\ListReadingsUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ListReadingsUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private ListReadingsUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(ListReadingsUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    /** Hers only, the latest thing that happened to each first: added today, started, ended. */
    public function testItListsTheCallersWholeLibraryLatestFirst(): void
    {
        $readings = $this->useCase->execute($this->alice());

        self::assertSame(
            [
                ['Sapiens : Une brève histoire de l\'humanité', ReadingStatusRegistry::TO_READ, 5120 + 100],
                ['Dune', ReadingStatusRegistry::READING, 7120 + 100],
                ['L\'Étranger', ReadingStatusRegistry::READ, 1860 + 100],
                ['Ulysse', ReadingStatusRegistry::ABANDONED, 1500],
            ],
            array_map(static fn (ReadingDataOutput $reading): array => [$reading->book->title, $reading->status, $reading->experience], $readings),
        );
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
            // The readings with their books.
            max: 1,
        );
    }

    public function testItsQueryCountDoesNotGrowWithTheLibrary(): void
    {
        [$fewer, $more] = $this->assertQueryCountDoesNotGrow(
            fn () => $this->alice(),
            fn (UserDataModel $currentUser) => $this->useCase->execute($currentUser),
            function (): void {
                foreach (['One', 'Two', 'Three'] as $title) {
                    $book = self::getContainer()->get(BookPersisterGateway::class)->create(
                        self::getContainer()->get(BookDataModelFactory::class)->build($title, 'Someone', 100),
                    );
                    self::getContainer()->get(CreateReadingUseCase::class)->execute(
                        $this->alice(),
                        new CreateReadingDataInput($this->idOf($book), ReadingStatusRegistry::TO_READ),
                    );
                }
            },
        );

        self::assertCount(count($fewer) + 3, $more);
    }

    private function idOf(BookDataModel $book): int
    {
        return $book->id ?? 0;
    }
}
