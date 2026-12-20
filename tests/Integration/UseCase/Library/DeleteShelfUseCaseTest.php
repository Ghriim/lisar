<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Validator\Library\DeleteShelfValidator;
use App\Fixtures\Library\ReadingFixtures;
use App\Fixtures\Library\ShelfFixtures;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\DeleteShelfUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DeleteShelfUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private DeleteShelfUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(DeleteShelfUseCase::class);
        $this->loadFixtures(ShelfFixtures::class);
    }

    /** Its books come off it and stay in the library, on their other shelves. */
    public function testItDeletesAShelfAndNoBook(): void
    {
        $shelfId = $this->shelfId(ShelfFixtures::ALICE_CLASSICS);

        $this->useCase->execute($this->alice(), $shelfId);

        self::assertNull($this->rereadShelf($shelfId));
        self::assertSame([], $this->shelvesOf($this->userBookId(ReadingFixtures::ALICE_ULYSSES)));
        self::assertSame(['Vacances 2027'], $this->shelvesOf($this->userBookId(ReadingFixtures::ALICE_THE_STRANGER)));
    }

    public function testItRefusesAnotherAccountsShelf(): void
    {
        $shelfId = $this->shelfId(ShelfFixtures::BOB_YOUTH);

        try {
            $this->useCase->execute($this->alice(), $shelfId);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(DeleteShelfValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]], $exception->violations);
        }

        self::assertNotNull($this->rereadShelf($shelfId));
    }

    public function testItAnswersAnUnknownShelfAsNotFound(): void
    {
        $this->expectException(DataModelNotFoundException::class);

        $this->useCase->execute($this->alice(), 999999);
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $shelfId = $this->shelfId(ShelfFixtures::ALICE_CLASSICS);

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $shelfId));
    }
}
