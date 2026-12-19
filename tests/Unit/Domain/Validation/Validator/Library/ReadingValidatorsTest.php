<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\Input\Library\AbandonReadingDataInput;
use App\Domain\DTO\Input\Library\CreateReadingDataInput;
use App\Domain\DTO\Input\Library\ListBooksDataInput;
use App\Domain\DTO\Input\Library\UpdateReadingPageDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\BookExistsConstraint;
use App\Domain\Validation\Constraint\Library\BookNotInLibraryConstraint;
use App\Domain\Validation\Constraint\Library\CurrentPageInBookConstraint;
use App\Domain\Validation\Constraint\Library\ReadingInStatusConstraint;
use App\Domain\Validation\Constraint\Library\StoppingPageInBookConstraint;
use App\Domain\Validation\Validator\Library\AbandonReadingValidator;
use App\Domain\Validation\Validator\Library\CreateReadingValidator;
use App\Domain\Validation\Validator\Library\DeleteReadingValidator;
use App\Domain\Validation\Validator\Library\FinishReadingValidator;
use App\Domain\Validation\Validator\Library\ListBooksValidator;
use App\Domain\Validation\Validator\Library\ReopenReadingValidator;
use App\Domain\Validation\Validator\Library\StartReadingValidator;
use App\Domain\Validation\Validator\Library\UpdateReadingPageValidator;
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

    public function testCreateLetsABookOfTheCatalogueThrough(): void
    {
        $this->expectNotToPerformAssertions();

        $this->createValidator()->validate($this->anyCurrentUser(), new CreateReadingDataInput(1, ReadingStatusRegistry::TO_READ), new BookDataModel(), null);
    }

    /** Nothing is preselected: neither the book nor where it goes. */
    public function testCreateRefusesWhatIsLeftOut(): void
    {
        $this->assertRefused(
            CreateReadingValidator::ERROR_CODE,
            ['bookId' => ['book_required'], 'status' => ['status_required']],
            fn () => $this->createValidator()->validate($this->anyCurrentUser(), new CreateReadingDataInput(), null, null),
        );
    }

    /** A reading starts open: it ends by finishing or giving up, never as it is added. */
    public function testCreateRefusesAnEndedStatus(): void
    {
        $this->assertRefused(
            CreateReadingValidator::ERROR_CODE,
            ['status' => ['status_invalid']],
            fn () => $this->createValidator()->validate($this->anyCurrentUser(), new CreateReadingDataInput(1, ReadingStatusRegistry::READ), new BookDataModel(), null),
        );
    }

    public function testCreateRefusesAnUnknownBook(): void
    {
        $this->assertRefused(
            CreateReadingValidator::ERROR_CODE,
            ['bookId' => [BookExistsConstraint::BOOK_UNKNOWN]],
            fn () => $this->createValidator()->validate($this->anyCurrentUser(), new CreateReadingDataInput(99, ReadingStatusRegistry::TO_READ), null, null),
        );
    }

    public function testCreateRefusesABookStillOpenInTheLibraryAndSaysEverythingAtOnce(): void
    {
        $this->assertRefused(
            CreateReadingValidator::ERROR_CODE,
            ['status' => ['status_invalid'], 'bookId' => [BookNotInLibraryConstraint::BOOK_ALREADY_IN_LIBRARY]],
            fn () => $this->createValidator()->validate(
                $this->anyCurrentUser(),
                new CreateReadingDataInput(1, 'nope'),
                new BookDataModel(),
                $this->readingOf($this->anyCurrentUser()),
            ),
        );
    }

    public function testStartLetsAReadingToReadOrStartedThrough(): void
    {
        $this->expectNotToPerformAssertions();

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
            ['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID], 'stoppedAtPage' => [StoppingPageInBookConstraint::STOPPED_AT_PAGE_BEYOND_BOOK]],
            fn () => $this->abandonValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READ, 300), new AbandonReadingDataInput(300)),
        );
    }

    public function testAbandonRefusesAPageLeftOutOrBelowOne(): void
    {
        $this->assertRefused(
            AbandonReadingValidator::ERROR_CODE,
            ['stoppedAtPage' => ['stopped_at_page_required']],
            fn () => $this->abandonValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser()), new AbandonReadingDataInput()),
        );
        $this->assertRefused(
            AbandonReadingValidator::ERROR_CODE,
            ['stoppedAtPage' => ['stopped_at_page_invalid']],
            fn () => $this->abandonValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser()), new AbandonReadingDataInput(0)),
        );
    }

    public function testUpdatePageLetsAPageOfTheBookThrough(): void
    {
        $this->expectNotToPerformAssertions();

        $this->pageValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), pageCount: 300), new UpdateReadingPageDataInput(300));
    }

    public function testUpdatePageRefusesAReadingNotStartedAndAPageBeyondTheBookAtOnce(): void
    {
        $this->assertRefused(
            UpdateReadingPageValidator::ERROR_CODE,
            ['status' => [ReadingInStatusConstraint::READING_STATUS_INVALID], 'currentPage' => [CurrentPageInBookConstraint::CURRENT_PAGE_BEYOND_BOOK]],
            fn () => $this->pageValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::TO_READ, 300), new UpdateReadingPageDataInput(301)),
        );
    }

    public function testUpdatePageRefusesANegativePage(): void
    {
        $this->assertRefused(
            UpdateReadingPageValidator::ERROR_CODE,
            ['currentPage' => ['current_page_invalid']],
            fn () => $this->pageValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser()), new UpdateReadingPageDataInput(-1)),
        );
    }

    public function testReopenAndDeleteLetAnyStatusOfTheirsThrough(): void
    {
        $this->expectNotToPerformAssertions();

        foreach (ReadingStatusRegistry::ALL as $status) {
            (new ReopenReadingValidator())->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), $status));
            (new DeleteReadingValidator())->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser(), $status));
        }
    }

    /** Someone else's reading: refused on that alone, whatever else the call carries. */
    public function testEveryChangeRefusesSomeoneElsesReading(): void
    {
        $notAllowed = ['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]];
        $theirs = $this->readingOf($this->currentUser(99), ReadingStatusRegistry::READ);
        $me = $this->anyCurrentUser();

        $this->assertRefused(StartReadingValidator::ERROR_CODE, $notAllowed, fn () => (new StartReadingValidator())->validate($me, $theirs));
        $this->assertRefused(FinishReadingValidator::ERROR_CODE, $notAllowed, fn () => (new FinishReadingValidator())->validate($me, $theirs));
        $this->assertRefused(AbandonReadingValidator::ERROR_CODE, $notAllowed, fn () => $this->abandonValidator()->validate($me, $theirs, new AbandonReadingDataInput(9999)));
        $this->assertRefused(UpdateReadingPageValidator::ERROR_CODE, $notAllowed, fn () => $this->pageValidator()->validate($me, $theirs, new UpdateReadingPageDataInput(9999)));
        $this->assertRefused(ReopenReadingValidator::ERROR_CODE, $notAllowed, fn () => (new ReopenReadingValidator())->validate($me, $theirs));
        $this->assertRefused(DeleteReadingValidator::ERROR_CODE, $notAllowed, fn () => (new DeleteReadingValidator())->validate($me, $theirs));
    }

    private function createValidator(): CreateReadingValidator
    {
        return new CreateReadingValidator($this->symfonyValidator);
    }

    private function abandonValidator(): AbandonReadingValidator
    {
        return new AbandonReadingValidator($this->symfonyValidator);
    }

    private function pageValidator(): UpdateReadingPageValidator
    {
        return new UpdateReadingPageValidator($this->symfonyValidator);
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
