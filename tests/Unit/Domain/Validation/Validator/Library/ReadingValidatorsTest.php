<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\DataModel\Library\ReadingDataModel;
use App\Domain\DTO\Input\Library\AbandonReadingDataInput;
use App\Domain\DTO\Input\Library\ListBooksDataInput;
use App\Domain\DTO\Input\Library\UpdateReadingEditionDataInput;
use App\Domain\DTO\Input\Library\UpdateReadingPositionDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\EditionFormatRegistry;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\CurrentPositionInEditionConstraint;
use App\Domain\Validation\Constraint\Library\EditionFitsReadingConstraint;
use App\Domain\Validation\Constraint\Library\EditionOfBookConstraint;
use App\Domain\Validation\Constraint\Library\NoOtherOpenReadingConstraint;
use App\Domain\Validation\Constraint\Library\NotLastReadingConstraint;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Constraint\Library\StoppingPositionInEditionConstraint;
use App\Domain\Validation\Validator\Library\AbandonReadingValidator;
use App\Domain\Validation\Validator\Library\AcquireReadingValidator;
use App\Domain\Validation\Validator\Library\DeleteReadingValidator;
use App\Domain\Validation\Validator\Library\FinishReadingValidator;
use App\Domain\Validation\Validator\Library\ListBooksValidator;
use App\Domain\Validation\Validator\Library\ReopenReadingValidator;
use App\Domain\Validation\Validator\Library\StartReadingValidator;
use App\Domain\Validation\Validator\Library\UpdateReadingEditionValidator;
use App\Domain\Validation\Validator\Library\UpdateReadingPositionValidator;
use App\Tests\CurrentUserTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ReadingValidatorsTest extends TestCase
{
    use CurrentUserTrait;

    private ValidatorInterface $symfonyValidator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->symfonyValidator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    public function testListBooksRefusesAPageBelowOne(): void
    {
        (new ListBooksValidator($this->symfonyValidator))->validate($this->anyCurrentUser(), new ListBooksDataInput('dune'));

        $this->assertRefused(
            ListBooksValidator::ERROR_CODE,
            ['page' => ['page_invalid']],
            fn () => (new ListBooksValidator($this->symfonyValidator))->validate($this->anyCurrentUser(), new ListBooksDataInput(page: 0)),
        );
    }

    public function testStartLetsAReadingWantedToReadOrStartedThrough(): void
    {
        $this->expectNotToPerformAssertions();

        (new StartReadingValidator())->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::WISHLIST));
        (new StartReadingValidator())->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::TO_READ));
        (new StartReadingValidator())->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READING));
    }

    public function testStartRefusesAnEndedReading(): void
    {
        $this->assertRefused(
            StartReadingValidator::ERROR_CODE,
            ['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID]],
            fn () => (new StartReadingValidator())->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READ)),
        );
    }

    public function testAcquireLetsAReadingWantedOrToReadThrough(): void
    {
        $this->expectNotToPerformAssertions();

        foreach ([ReadingStatusRegistry::WISHLIST, ReadingStatusRegistry::TO_READ] as $status) {
            (new AcquireReadingValidator())->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), $status));
        }
    }

    /** Started or ended, the book is had already. */
    public function testAcquireRefusesAReadingStartedOrEnded(): void
    {
        foreach ([ReadingStatusRegistry::READING, ReadingStatusRegistry::READ, ReadingStatusRegistry::ABANDONED] as $status) {
            $this->assertRefused(
                AcquireReadingValidator::ERROR_CODE,
                ['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID]],
                fn () => (new AcquireReadingValidator())->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), $status)),
            );
        }
    }

    /** A book wanted is had before it is finished or given up on. */
    public function testFinishAndAbandonRefuseAReadingWanted(): void
    {
        $wanted = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::WISHLIST);
        $refused = ['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID]];

        $this->assertRefused(FinishReadingValidator::ERROR_CODE, $refused, fn () => (new FinishReadingValidator())->validate($this->anyCurrentUser(), $wanted));
        $this->assertRefused(AbandonReadingValidator::ERROR_CODE, $refused, fn () => $this->abandonValidator()->validate($this->anyCurrentUser(), $wanted, new AbandonReadingDataInput(120)));
    }

    /** « Abandonné » is reopened first. */
    public function testFinishRefusesAnAbandonedReading(): void
    {
        (new FinishReadingValidator())->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::TO_READ));

        $this->assertRefused(
            FinishReadingValidator::ERROR_CODE,
            ['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID]],
            fn () => (new FinishReadingValidator())->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::ABANDONED)),
        );
    }

    /** An abandoned reading's stopping page can be corrected: giving up again. */
    public function testAbandonLetsAnOpenOrAbandonedReadingThrough(): void
    {
        $this->expectNotToPerformAssertions();

        foreach ([ReadingStatusRegistry::TO_READ, ReadingStatusRegistry::READING, ReadingStatusRegistry::ABANDONED] as $status) {
            $this->abandonValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), $status), new AbandonReadingDataInput(120));
        }
    }

    public function testAbandonRefusesAReadReadingAndAPageNotBeforeTheLastAtOnce(): void
    {
        $this->assertRefused(
            AbandonReadingValidator::ERROR_CODE,
            ['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID], 'stoppedAtPosition' => [StoppingPositionInEditionConstraint::STOPPED_AT_POSITION_BEYOND_EDITION]],
            fn () => $this->abandonValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READ, 300), new AbandonReadingDataInput(300)),
        );
    }

    public function testAbandonRefusesAPageLeftOutOrBelowOne(): void
    {
        $this->assertRefused(
            AbandonReadingValidator::ERROR_CODE,
            ['stoppedAtPosition' => ['stopped_at_position_required']],
            fn () => $this->abandonValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser()), new AbandonReadingDataInput()),
        );
        $this->assertRefused(
            AbandonReadingValidator::ERROR_CODE,
            ['stoppedAtPosition' => ['stopped_at_position_invalid']],
            fn () => $this->abandonValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser()), new AbandonReadingDataInput(0)),
        );
    }

    public function testUpdatePageLetsAPageOfTheBookThrough(): void
    {
        $this->expectNotToPerformAssertions();

        $this->pageValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), pageCount: 300), new UpdateReadingPositionDataInput(300));
    }

    public function testUpdatePageRefusesAReadingNotStartedAndAPageBeyondTheBookAtOnce(): void
    {
        $this->assertRefused(
            UpdateReadingPositionValidator::ERROR_CODE,
            ['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID], 'currentPosition' => [CurrentPositionInEditionConstraint::CURRENT_POSITION_BEYOND_EDITION]],
            fn () => $this->pageValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::TO_READ, 300), new UpdateReadingPositionDataInput(301)),
        );
    }

    public function testUpdatePageRefusesANegativePage(): void
    {
        $this->assertRefused(
            UpdateReadingPositionValidator::ERROR_CODE,
            ['currentPosition' => ['current_position_invalid']],
            fn () => $this->pageValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser()), new UpdateReadingPositionDataInput(-1)),
        );
    }

    public function testReopenAndDeleteLetAnyStatusOfTheirsThrough(): void
    {
        $this->expectNotToPerformAssertions();

        foreach (ReadingStatusRegistry::ALL as $status) {
            (new ReopenReadingValidator())->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), $status));
            $reading = $this->readingOf($this->anyCurrentUser(), $status);
            $this->anotherReadingOf($reading, ReadingStatusRegistry::READ);
            (new DeleteReadingValidator())->validate($this->anyCurrentUser(), $reading);
        }
    }

    /** A book is read one time at once. */
    public function testReopenRefusesAnEndedReadingWhileAnotherIsOpen(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READ);
        $this->anotherReadingOf($reading, ReadingStatusRegistry::TO_READ);

        $this->assertRefused(
            ReopenReadingValidator::ERROR_CODE,
            ['id' => [NoOtherOpenReadingConstraint::READING_STILL_OPEN]],
            fn () => (new ReopenReadingValidator())->validate($this->anyCurrentUser(), $reading),
        );
    }

    /** The last one goes with the book. */
    public function testDeleteRefusesTheBooksLastReading(): void
    {
        $this->assertRefused(
            DeleteReadingValidator::ERROR_CODE,
            ['id' => [NotLastReadingConstraint::LAST_READING]],
            fn () => (new DeleteReadingValidator())->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser())),
        );
    }

    /** An open reading, whatever its status, takes another edition of its book. */
    public function testUpdateEditionLetsAnOpenReadingTakeAnotherEditionOfItsBook(): void
    {
        $this->expectNotToPerformAssertions();

        foreach (ReadingStatusRegistry::OPEN as $status) {
            $reading = $this->readingOf($this->anyCurrentUser(), $status);
            $this->editionValidator()->validate($this->anyCurrentUser(), $reading, new UpdateReadingEditionDataInput(2), $this->otherEditionOf($reading, 300));
        }
    }

    /** An ended reading keeps the edition it earned by; an edition left out is refused with it. */
    public function testUpdateEditionRefusesAnEndedReadingAndAnEditionLeftOutAtOnce(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READ);

        $this->assertRefused(
            UpdateReadingEditionValidator::ERROR_CODE,
            ['editionId' => ['edition_required'], 'status' => [ReadingInStatusConstraint::READING_STATUS_INVALID]],
            fn () => $this->editionValidator()->validate($this->anyCurrentUser(), $reading, new UpdateReadingEditionDataInput(), null),
        );
    }

    public function testUpdateEditionRefusesAnEditionOfAnotherBook(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser());
        $otherBook = new BookDataModel();
        $otherBook->id = 2;
        $otherEdition = new EditionDataModel();
        $otherEdition->book = $otherBook;

        $this->assertRefused(
            UpdateReadingEditionValidator::ERROR_CODE,
            ['editionId' => [EditionOfBookConstraint::EDITION_UNKNOWN]],
            fn () => $this->editionValidator()->validate($this->anyCurrentUser(), $reading, new UpdateReadingEditionDataInput(2), $otherEdition),
        );
    }

    /** « En cours » at page 250, it does not move to a 200-page edition. */
    public function testUpdateEditionRefusesAnEditionEndingBeforeTheReadingsPage(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READING, 300);
        $reading->currentPosition = 250;

        $this->assertRefused(
            UpdateReadingEditionValidator::ERROR_CODE,
            ['editionId' => [EditionFitsReadingConstraint::EDITION_TOO_SHORT]],
            fn () => $this->editionValidator()->validate($this->anyCurrentUser(), $reading, new UpdateReadingEditionDataInput(2), $this->otherEditionOf($reading, 200)),
        );
    }

    /** Someone else's reading: refused on that alone, whatever else the call carries. */
    public function testEveryChangeRefusesSomeoneElsesReading(): void
    {
        $notAllowed = ['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]];
        $theirs = $this->readingOf($this->currentUser(99), ReadingStatusRegistry::READ);
        $me = $this->anyCurrentUser();

        $this->assertRefused(StartReadingValidator::ERROR_CODE, $notAllowed, fn () => (new StartReadingValidator())->validate($me, $theirs));
        $this->assertRefused(AcquireReadingValidator::ERROR_CODE, $notAllowed, fn () => (new AcquireReadingValidator())->validate($me, $theirs));
        $this->assertRefused(FinishReadingValidator::ERROR_CODE, $notAllowed, fn () => (new FinishReadingValidator())->validate($me, $theirs));
        $this->assertRefused(AbandonReadingValidator::ERROR_CODE, $notAllowed, fn () => $this->abandonValidator()->validate($me, $theirs, new AbandonReadingDataInput(9999)));
        $this->assertRefused(UpdateReadingPositionValidator::ERROR_CODE, $notAllowed, fn () => $this->pageValidator()->validate($me, $theirs, new UpdateReadingPositionDataInput(9999)));
        $this->assertRefused(ReopenReadingValidator::ERROR_CODE, $notAllowed, fn () => (new ReopenReadingValidator())->validate($me, $theirs));
        $this->assertRefused(DeleteReadingValidator::ERROR_CODE, $notAllowed, fn () => (new DeleteReadingValidator())->validate($me, $theirs));
        $this->assertRefused(UpdateReadingEditionValidator::ERROR_CODE, $notAllowed, fn () => $this->editionValidator()->validate($me, $theirs, new UpdateReadingEditionDataInput(), null));
    }

    /** A second print edition of the reading's book, of that many pages. */
    private function otherEditionOf(ReadingDataModel $reading, int $pageCount): EditionDataModel
    {
        $edition = new EditionDataModel();
        $edition->id = 2;
        $edition->book = $reading->userBook->book;
        $edition->format = EditionFormatRegistry::PRINT;
        $edition->pageCount = $pageCount;

        return $edition;
    }

    private function editionValidator(): UpdateReadingEditionValidator
    {
        return new UpdateReadingEditionValidator($this->symfonyValidator);
    }

    private function anotherReadingOf(ReadingDataModel $reading, string $status): void
    {
        $other = new ReadingDataModel();
        $other->userBook = $reading->userBook;
        $other->status = $status;
        $reading->userBook->readings->add($other);
    }

    private function abandonValidator(): AbandonReadingValidator
    {
        return new AbandonReadingValidator($this->symfonyValidator);
    }

    private function pageValidator(): UpdateReadingPositionValidator
    {
        return new UpdateReadingPositionValidator($this->symfonyValidator);
    }

    /** @param array<string, list<string>> $violations */
    private function assertRefused(string $errorCode, array $violations, callable $validate): void
    {
        try {
            $validate();
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame($errorCode, $exception->errorCode);
            self::assertSame($violations, $exception->violations);
        }
    }
}
