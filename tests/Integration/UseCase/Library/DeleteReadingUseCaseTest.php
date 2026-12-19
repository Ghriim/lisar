<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\NotLastReadingConstraint;
use App\Domain\Validation\Validator\Library\DeleteReadingValidator;
use App\Fixtures\Library\ReadingFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\DeleteReadingUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** That deleting takes back what the reading earned is EarnReadingExperienceEventHandlerTest's. */
final class DeleteReadingUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private DeleteReadingUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(DeleteReadingUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    public function testItDeletesAReadingWhateverItsStatus(): void
    {
        $readingId = $this->readingId(ReadingFixtures::ALICE_READ);

        $this->useCase->execute($this->alice(), $readingId);

        self::assertNull($this->reread($readingId));
        // The other reading of the book stays, and the book with it.
        self::assertSame([$this->readingId(ReadingFixtures::ALICE_READ_BEFORE)], array_map(
            static fn ($reading): ?int => $reading->id,
            $this->rereadUserBook($this->userBookId(ReadingFixtures::ALICE_THE_STRANGER))?->readings->toArray() ?? [],
        ));
    }

    /** Dune has that one reading only: it goes with the book. */
    public function testItRefusesTheBooksLastReading(): void
    {
        $readingId = $this->readingId(ReadingFixtures::ALICE_READING);

        try {
            $this->useCase->execute($this->alice(), $readingId);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(DeleteReadingValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['id' => [NotLastReadingConstraint::LAST_READING]], $exception->violations);
        }

        self::assertNotNull($this->reread($readingId));
    }

    public function testItRefusesAnotherAccountsReading(): void
    {
        $readingId = $this->readingId(ReadingFixtures::ALICE_READ);

        try {
            $this->useCase->execute($this->admin(), $readingId);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(DeleteReadingValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]], $exception->violations);
        }

        self::assertNotNull($this->reread($readingId));
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $readingId = $this->readingId(ReadingFixtures::ALICE_READ);

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $readingId));
    }
}
