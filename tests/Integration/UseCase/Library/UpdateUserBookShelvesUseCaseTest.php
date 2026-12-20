<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Input\Library\UpdateUserBookShelvesDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\ShelvesOfOwnerConstraint;
use App\Domain\Validation\Validator\Library\UpdateUserBookShelvesValidator;
use App\Fixtures\Library\ReadingFixtures;
use App\Fixtures\Library\ShelfFixtures;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\UpdateUserBookShelvesUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class UpdateUserBookShelvesUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private UpdateUserBookShelvesUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(UpdateUserBookShelvesUseCase::class);
        $this->loadFixtures(ShelfFixtures::class);
    }

    /** On those sent, off the others: L'Étranger leaves « Vacances 2027 » for « Prêtés ». */
    public function testItPutsTheBookOnTheShelvesSentAndOffTheOthers(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER);

        $output = $this->useCase->execute($this->alice(), $userBookId, new UpdateUserBookShelvesDataInput([
            $this->shelfId(ShelfFixtures::ALICE_LENT),
            $this->shelfId(ShelfFixtures::ALICE_CLASSICS),
        ]));

        self::assertSame(['Classiques', 'Prêtés'], array_map(static fn ($shelf): string => $shelf->name, $output->shelves));
        self::assertSame(['Classiques', 'Prêtés'], $this->shelvesOf($userBookId));
        // Its rating did not move.
        self::assertSame(9, $output->rating);
    }

    public function testNoShelfTakesItOffEveryOne(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER);

        self::assertSame([], $this->useCase->execute($this->alice(), $userBookId, new UpdateUserBookShelvesDataInput([]))->shelves);
        self::assertSame([], $this->shelvesOf($userBookId));
    }

    /** A book wanted goes on a shelf as well as one had. */
    public function testABookWantedGoesOnAShelf(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_THE_SOUND_OF_PAGES);

        $this->useCase->execute($this->alice(), $userBookId, new UpdateUserBookShelvesDataInput([$this->shelfId(ShelfFixtures::ALICE_LENT)]));

        self::assertSame(['Prêtés'], $this->shelvesOf($userBookId));
    }

    /** Someone else's shelf is refused as an unknown one would be, and nothing moves. */
    public function testItRefusesAShelfNotHers(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER);

        try {
            $this->useCase->execute($this->alice(), $userBookId, new UpdateUserBookShelvesDataInput([$this->shelfId(ShelfFixtures::BOB_YOUTH), $this->shelfId(ShelfFixtures::ALICE_LENT)]));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateUserBookShelvesValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['shelfIds' => [ShelvesOfOwnerConstraint::SHELF_UNKNOWN]], $exception->violations);
        }

        self::assertSame(['Classiques', 'Vacances 2027'], $this->shelvesOf($userBookId));
    }

    public function testItRefusesAnotherAccountsLibraryBook(): void
    {
        try {
            $this->useCase->execute($this->admin(), $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER), new UpdateUserBookShelvesDataInput([]));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]], $exception->violations);
        }

        self::assertSame(['Classiques', 'Vacances 2027'], $this->shelvesOf($this->userBookId(ReadingFixtures::ALICE_THE_STRANGER)));
    }

    public function testItAnswersAnUnknownLibraryBookAsNotFound(): void
    {
        $this->expectException(DataModelNotFoundException::class);

        $this->useCase->execute($this->alice(), 999999, new UpdateUserBookShelvesDataInput([]));
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER);
        $shelfIds = [$this->shelfId(ShelfFixtures::ALICE_LENT)];

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $userBookId, new UpdateUserBookShelvesDataInput($shelfIds)));
    }
}
