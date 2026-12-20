<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Event\Library\ReadingUpdatedEvent;
use App\Domain\DTO\Event\Library\UserBookUpdatedEvent;
use App\Domain\DTO\Input\Library\UpdateUserBookDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\EditionOfBookConstraint;
use App\Domain\Validation\Validator\Library\UpdateUserBookValidator;
use App\Fixtures\Library\BookFixtures;
use App\Fixtures\Library\ReadingFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\RecordedEventsTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\UpdateUserBookUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class UpdateUserBookUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use RecordedEventsTrait;
    use SignedInUserTrait;

    private UpdateUserBookUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(UpdateUserBookUseCase::class);
        $this->loadFixtures(ReadingFixtures::class);
    }

    public function testItRatesAndReviewsABook(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_DUNE);

        $output = $this->useCase->execute($this->alice(), $userBookId, new UpdateUserBookDataInput($this->editionId(BookFixtures::DUNE_LAFFONT), 8, 'Arrakis.'));

        self::assertSame([8, 'Arrakis.'], [$output->rating, $output->review]);
        $reread = $this->rereadUserBook($userBookId);
        self::assertSame([8, 'Arrakis.'], [$reread?->rating, $reread?->review]);
        // Rated: the book's community rating is to be worked out again.
        self::assertTrue($this->assertEventRaised(UserBookUpdatedEvent::class)->ratingChanged);
        $this->assertNoEventRaised(ReadingUpdatedEvent::class);
    }

    public function testItSaysWhenTheRatingDidNotMove(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER);

        $this->useCase->execute($this->alice(), $userBookId, new UpdateUserBookDataInput($this->editionId(BookFixtures::THE_STRANGER_FOLIO), 9, 'Relu, toujours aussi sec.'));

        self::assertFalse($this->assertEventRaised(UserBookUpdatedEvent::class)->ratingChanged);
    }

    /** Sent as a whole: null blanks them, and a review of spaces is none. */
    public function testItBlanksTheRatingAndTheReview(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER);

        $output = $this->useCase->execute($this->alice(), $userBookId, new UpdateUserBookDataInput($this->editionId(BookFixtures::THE_STRANGER_FOLIO), null, '   '));

        self::assertSame([null, null], [$output->rating, $output->review]);
    }

    /** What was earned does not move: the readings ended earned by the edition they were read in. */
    public function testItChangesTheEditionOwned(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_THE_STRANGER);

        $output = $this->useCase->execute($this->alice(), $userBookId, new UpdateUserBookDataInput($this->editionId(BookFixtures::THE_STRANGER_BLANCHE)));

        self::assertSame(160, $output->edition->pageCount);
        // Read in the 186-page edition: what each reading earned stays 1 860 + 100.
        self::assertSame([1960, 1960], array_map(static fn ($reading): int => $reading->experience, $output->readings));
        self::assertSame($this->editionId(BookFixtures::THE_STRANGER_BLANCHE), $this->rereadUserBook($userBookId)?->edition->id);
        $this->assertNoEventRaised(ReadingUpdatedEvent::class);
    }

    /** From audio to paper, the reading « En cours » follows, its position unsaid: minutes are not pages. */
    public function testTheOpenReadingFollowsTheEditionOwned(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_GOOD_OMENS);

        $output = $this->useCase->execute($this->alice(), $userBookId, new UpdateUserBookDataInput($this->editionId(BookFixtures::GOOD_OMENS_JAI_LU)));

        $reading = $this->latestReading($output);
        self::assertSame([$this->editionId(BookFixtures::GOOD_OMENS_JAI_LU), null, 4160 + 100], [$reading->editionId, $reading->currentPosition, $reading->experience]);
    }

    public function testItRefusesAnEditionOfAnotherBook(): void
    {
        $this->assertRefused(
            ['editionId' => [EditionOfBookConstraint::EDITION_UNKNOWN]],
            fn () => $this->useCase->execute($this->alice(), $this->userBookId(ReadingFixtures::ALICE_DUNE), new UpdateUserBookDataInput($this->editionId(BookFixtures::CLEAN_CODE_PEARSON))),
        );
    }

    public function testItRefusesAnotherAccountsBook(): void
    {
        $this->assertRefused(
            ['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]],
            fn () => $this->useCase->execute($this->admin(), $this->userBookId(ReadingFixtures::ALICE_DUNE), new UpdateUserBookDataInput($this->editionId(BookFixtures::DUNE_LAFFONT), 1)),
        );
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $userBookId = $this->userBookId(ReadingFixtures::ALICE_DUNE);
        $editionId = $this->editionId(BookFixtures::DUNE_POCKET);

        $this->assertQueryCountAtMost(
            fn () => $this->alice(),
            fn ($currentUser) => $this->useCase->execute($currentUser, $userBookId, new UpdateUserBookDataInput($editionId, 5)),
        );
    }

    /** @param array<string, list<string>> $violations */
    private function assertRefused(array $violations, callable $execute): void
    {
        try {
            $execute();
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateUserBookValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame($violations, $exception->violations);
        }
    }
}
