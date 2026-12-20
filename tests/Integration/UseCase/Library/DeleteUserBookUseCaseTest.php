<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Event\Library\UserBookDeletedEvent;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Validator\Library\DeleteUserBookValidator;
use App\Fixtures\Library\ReadingFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\DeleteUserBookUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DeleteUserBookUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private DeleteUserBookUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(DeleteUserBookUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    public function testItTakesTheBookOutWithItsReadings(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER);

        $this->useCase->execute($this->alice(), $userBookId);

        self::assertNull($this->rereadUserBook($userBookId));
        self::assertNull($this->reread($this->readingId(ReadingFixtures::ALICE_READ)));
        self::assertNull($this->reread($this->readingId(ReadingFixtures::ALICE_READ_BEFORE)));
        // Rated 9, it leaves L'Étranger's community rating.
        $event = $this->assertEventRaised(UserBookDeletedEvent::class);
        self::assertSame(['L\'Étranger', true], [$event->book->title, $event->wasRated]);
    }

    public function testItRefusesAnotherAccountsBook(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER);

        try {
            $this->useCase->execute($this->admin(), $userBookId);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(DeleteUserBookValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]], $exception->violations);
        }

        self::assertNotNull($this->rereadUserBook($userBookId));
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER);

        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, $userBookId));
    }
}
