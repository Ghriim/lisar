<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Input\Library\CreateReadingDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\NoOtherOpenReadingConstraint;
use App\Domain\Validation\Validator\Library\CreateReadingValidator;
use App\Fixtures\Library\ReadingFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\CreateReadingUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Reading a book of the library again. */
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

    /** A new reading, the latest; the earlier ones left as they were. */
    public function testABookReadBeforeIsReadAgain(): void
    {
        $output = $this->useCase->execute($this->alice(), $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER), new CreateReadingDataInput(ReadingStatusRegistry::READING));

        self::assertCount(3, $output->readings);
        $reading = $this->latestReading($output);
        self::assertSame(ReadingStatusRegistry::READING, $reading->status);
        self::assertNotNull($reading->startedAt);
        self::assertSame(ReadingStatusRegistry::READ, $this->reread($this->readingId(ReadingFixtures::ALICE_READ))?->status);
        $this->assertNoEventRaised();
    }

    public function testAnAbandonedBookIsReadAgainToRead(): void
    {
        $output = $this->useCase->execute($this->alice(), $this->userBookId(ReadingFixtures::ALICE_ULYSSES), new CreateReadingDataInput(ReadingStatusRegistry::TO_READ));

        self::assertSame([ReadingStatusRegistry::TO_READ, ReadingStatusRegistry::ABANDONED], array_map(static fn ($reading): string => $reading->status, $output->readings));
    }

    public function testItRefusesABookStillOpen(): void
    {
        $this->assertRefused(
            ['id' => [NoOtherOpenReadingConstraint::READING_STILL_OPEN]],
            fn () => $this->useCase->execute($this->alice(), $this->userBookId(ReadingFixtures::ALICE_DUNE), new CreateReadingDataInput(ReadingStatusRegistry::TO_READ)),
        );
    }

    public function testItRefusesAnotherAccountsBook(): void
    {
        $this->assertRefused(
            ['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]],
            fn () => $this->useCase->execute($this->admin(), $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER), new CreateReadingDataInput(ReadingStatusRegistry::TO_READ)),
        );
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER);

        $this->assertQueryCountAtMost(
            fn () => $this->alice(),
            fn ($currentUser) => $this->useCase->execute($currentUser, $userBookId, new CreateReadingDataInput(ReadingStatusRegistry::TO_READ)),
        );
    }

    /** @param array<string, list<string>> $violations */
    private function assertRefused(array $violations, callable $execute): void
    {
        try {
            $execute();
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(CreateReadingValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame($violations, $exception->violations);
        }
    }
}
