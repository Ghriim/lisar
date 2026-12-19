<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Input\Library\CreateReadingDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Library\BookExistsConstraint;
use App\Domain\Validation\Constraint\Library\BookNotInLibraryConstraint;
use App\Domain\Validation\Validator\Library\CreateReadingValidator;
use App\Fixtures\Library\BookFixtures;
use App\Fixtures\Library\ReadingFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\CreateReadingUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CreateReadingUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private CreateReadingUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(CreateReadingUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    public function testItAddsABookEnCoursStartedNow(): void
    {
        $output = $this->useCase->execute($this->alice(), new CreateReadingDataInput($this->bookId(BookFixtures::CLEAN_CODE), ReadingStatusRegistry::READING));

        self::assertSame([ReadingStatusRegistry::READING, 'Clean Code', 4640 + 100], [$output->status, $output->book->title, $output->experience]);
        self::assertNotNull($output->startedAt);

        $reread = $this->reread($output->id);
        self::assertNotNull($reread);
        self::assertSame([ReadingStatusRegistry::READING, $this->alice()->id], [$reread->status, $reread->owner->id]);
        self::assertNotNull($reread->startedAt);
        // Created open: nothing earned, nothing raised.
        $this->assertNoEventRaised();
    }

    public function testItAddsABookToReadNotStarted(): void
    {
        $output = $this->useCase->execute($this->alice(), new CreateReadingDataInput($this->bookId(BookFixtures::CLEAN_CODE), ReadingStatusRegistry::TO_READ));

        self::assertSame(ReadingStatusRegistry::TO_READ, $output->status);
        self::assertNull($output->startedAt);
    }

    /** Read before, it is read again: a new reading, the earlier one left as it was. */
    public function testABookReadBeforeIsReadAgain(): void
    {
        $output = $this->useCase->execute($this->alice(), new CreateReadingDataInput($this->bookId(BookFixtures::THE_STRANGER), ReadingStatusRegistry::READING));

        self::assertNotSame($this->readingId(ReadingFixtures::ALICE_READ), $output->id);
        self::assertSame(ReadingStatusRegistry::READ, $this->reread($this->readingId(ReadingFixtures::ALICE_READ))?->status);
    }

    public function testItRefusesABookStillOpenInTheLibrary(): void
    {
        $this->assertRefused(['bookId' => [BookNotInLibraryConstraint::BOOK_ALREADY_IN_LIBRARY]], new CreateReadingDataInput($this->bookId(BookFixtures::SAPIENS), ReadingStatusRegistry::READING));
    }

    /** Someone else's open reading of it is theirs: it bars nothing. */
    public function testAnotherAccountsReadingOfTheBookBarsNothing(): void
    {
        $output = $this->useCase->execute($this->alice(), new CreateReadingDataInput($this->bookId(BookFixtures::THE_LITTLE_PRINCE), ReadingStatusRegistry::TO_READ));

        self::assertSame('Le Petit Prince', $output->book->title);
    }

    public function testItRefusesAnUnknownBook(): void
    {
        $this->assertRefused(['bookId' => [BookExistsConstraint::BOOK_UNKNOWN]], new CreateReadingDataInput(999999, ReadingStatusRegistry::TO_READ));
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $bookId = $this->bookId(BookFixtures::CLEAN_CODE);

        $this->assertQueryCountAtMost(
            fn () => $this->alice(),
            fn ($currentUser) => $this->useCase->execute($currentUser, new CreateReadingDataInput($bookId, ReadingStatusRegistry::TO_READ)),
        );
    }

    /** @param array<string, list<string>> $violations */
    private function assertRefused(array $violations, CreateReadingDataInput $input): void
    {
        try {
            $this->useCase->execute($this->alice(), $input);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(CreateReadingValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame($violations, $exception->violations);
        }
    }
}
