<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\CreateShelfDataInput;
use App\Domain\DTO\Output\Library\ShelfDataOutput;
use App\Fixtures\Library\ShelfFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\CreateShelfUseCase;
use App\UseCase\Library\ListShelvesUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ListShelvesUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private ListShelvesUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(ListShelvesUseCase::class);
        $this->loadFixtures(ShelfFixtures::class);
    }

    /** Hers only, by name, the empty one too. */
    public function testItListsTheCallersShelvesByName(): void
    {
        self::assertSame(
            [
                [$this->shelfId(ShelfFixtures::ALICE_CLASSICS), 'Classiques'],
                [$this->shelfId(ShelfFixtures::ALICE_LENT), 'Prêtés'],
                [$this->shelfId(ShelfFixtures::ALICE_HOLIDAYS), 'Vacances 2027'],
            ],
            array_map(static fn (ShelfDataOutput $shelf): array => [$shelf->id, $shelf->name], $this->useCase->execute($this->alice())),
        );
    }

    public function testSomeoneWithNoShelfGetsNothing(): void
    {
        self::assertSame([], $this->useCase->execute($this->admin()));
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $this->assertQueryCountAtMost(fn () => $this->alice(), fn (UserDataModel $currentUser) => $this->useCase->execute($currentUser), max: 1);
    }

    public function testItsQueryCountDoesNotGrowWithTheShelves(): void
    {
        [$fewer, $more] = $this->assertQueryCountDoesNotGrow(
            fn () => $this->alice(),
            fn (UserDataModel $currentUser) => $this->useCase->execute($currentUser),
            function (): void {
                foreach (['À offrir', 'Relire un jour'] as $name) {
                    self::getContainer()->get(CreateShelfUseCase::class)->execute($this->alice(), new CreateShelfDataInput($name));
                }
            },
        );

        self::assertCount(count($fewer) + 2, $more);
    }
}
