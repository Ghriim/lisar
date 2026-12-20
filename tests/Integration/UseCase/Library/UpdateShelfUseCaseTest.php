<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Input\Library\UpdateShelfDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\ShelfNameAvailableConstraint;
use App\Domain\Validation\Validator\Library\UpdateShelfValidator;
use App\Fixtures\Library\ReadingFixtures;
use App\Fixtures\Library\ShelfFixtures;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\UpdateShelfUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class UpdateShelfUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private UpdateShelfUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(UpdateShelfUseCase::class);
        $this->loadFixtures(ShelfFixtures::class);
    }

    /** Renamed, it keeps its books. */
    public function testItRenamesAShelf(): void
    {
        $shelfId = $this->shelfId(ShelfFixtures::ALICE_CLASSICS);

        self::assertSame('Les classiques', $this->useCase->execute($this->alice(), $shelfId, new UpdateShelfDataInput('Les classiques '))->name);
        self::assertSame('Les classiques', $this->rereadShelf($shelfId)?->name);
        self::assertSame(['Les classiques'], $this->shelvesOf($this->userBookId(ReadingFixtures::ALICE_ULYSSES)));
    }

    public function testAShelfMayKeepItsOwnName(): void
    {
        self::assertSame('Classiques', $this->useCase->execute($this->alice(), $this->shelfId(ShelfFixtures::ALICE_CLASSICS), new UpdateShelfDataInput('Classiques'))->name);
    }

    public function testItRefusesTheNameOfAnotherOfHerShelves(): void
    {
        try {
            $this->useCase->execute($this->alice(), $this->shelfId(ShelfFixtures::ALICE_CLASSICS), new UpdateShelfDataInput('Prêtés'));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateShelfValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['name' => [ShelfNameAvailableConstraint::SHELF_NAME_ALREADY_USED]], $exception->violations);
        }
    }

    public function testItRefusesAnotherAccountsShelf(): void
    {
        $shelfId = $this->shelfId(ShelfFixtures::BOB_YOUTH);

        try {
            $this->useCase->execute($this->alice(), $shelfId, new UpdateShelfDataInput('À moi'));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]], $exception->violations);
        }

        self::assertSame('Jeunesse', $this->rereadShelf($shelfId)?->name);
    }

    public function testItAnswersAnUnknownShelfAsNotFound(): void
    {
        $this->expectException(DataModelNotFoundException::class);

        $this->useCase->execute($this->alice(), 999999, new UpdateShelfDataInput('Rien'));
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $shelfId = $this->shelfId(ShelfFixtures::ALICE_CLASSICS);

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $shelfId, new UpdateShelfDataInput('Les classiques')));
    }
}
