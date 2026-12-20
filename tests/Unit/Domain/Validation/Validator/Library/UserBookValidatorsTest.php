<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\BookDataModel;
use App\Domain\DTO\DataModel\Library\EditionDataModel;
use App\Domain\DTO\Input\Library\CreateReadingDataInput;
use App\Domain\DTO\Input\Library\CreateUserBookDataInput;
use App\Domain\DTO\Input\Library\UpdateUserBookDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Library\EditionFormatRegistry;
use App\Domain\Registry\Library\ReadingStatusRegistry;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\BookExistsConstraint;
use App\Domain\Validation\Constraint\Library\BookNotInLibraryConstraint;
use App\Domain\Validation\Constraint\Library\EditionFitsReadingsConstraint;
use App\Domain\Validation\Constraint\Library\EditionOfBookConstraint;
use App\Domain\Validation\Constraint\Library\NoOtherOpenReadingConstraint;
use App\Domain\Validation\Validator\Library\CreateReadingValidator;
use App\Domain\Validation\Validator\Library\CreateUserBookValidator;
use App\Domain\Validation\Validator\Library\DeleteUserBookValidator;
use App\Domain\Validation\Validator\Library\UpdateUserBookValidator;
use App\Tests\CurrentUserTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class UserBookValidatorsTest extends TestCase
{
    use CurrentUserTrait;

    private ValidatorInterface $symfonyValidator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->symfonyValidator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    public function testCreateLetsABookOfTheCatalogueInOneOfItsEditionsThrough(): void
    {
        $this->expectNotToPerformAssertions();
        $edition = $this->readingOf($this->anyCurrentUser())->userBook->edition;

        $this->createValidator()->validate($this->anyCurrentUser(), new CreateUserBookDataInput(1, 1, ReadingStatusRegistry::TO_READ), $edition->book, $edition, null);
    }

    /** A book wanted, not had yet, is added « Envie », in the edition aimed at. */
    public function testCreateLetsABookWantedThrough(): void
    {
        $this->expectNotToPerformAssertions();
        $edition = $this->readingOf($this->anyCurrentUser())->userBook->edition;

        $this->createValidator()->validate($this->anyCurrentUser(), new CreateUserBookDataInput(1, 1, ReadingStatusRegistry::WISHLIST), $edition->book, $edition, null);
    }

    /** Nothing is preselected: not the book, not the edition, not where it goes. */
    public function testCreateRefusesWhatIsLeftOut(): void
    {
        $this->assertRefused(
            CreateUserBookValidator::ERROR_CODE,
            ['bookId' => ['book_required'], 'editionId' => ['edition_required'], 'status' => ['status_required']],
            fn () => $this->createValidator()->validate($this->anyCurrentUser(), new CreateUserBookDataInput(), null, null, null),
        );
    }

    public function testCreateRefusesAnUnknownBook(): void
    {
        $this->assertRefused(
            CreateUserBookValidator::ERROR_CODE,
            ['bookId' => [BookExistsConstraint::BOOK_UNKNOWN]],
            fn () => $this->createValidator()->validate($this->anyCurrentUser(), new CreateUserBookDataInput(99, 1, ReadingStatusRegistry::TO_READ), null, null, null),
        );
    }

    public function testCreateRefusesABookAlreadyInTheLibraryAnEditionOfAnotherBookAndAnEndedStatusAtOnce(): void
    {
        $userBook = $this->readingOf($this->anyCurrentUser())->userBook;
        $otherBook = new BookDataModel();
        $otherBook->id = 2;
        $otherEdition = new EditionDataModel();
        $otherEdition->book = $otherBook;

        $this->assertRefused(
            CreateUserBookValidator::ERROR_CODE,
            [
                'status' => ['status_invalid'],
                'bookId' => [BookNotInLibraryConstraint::BOOK_ALREADY_IN_LIBRARY],
                'editionId' => [EditionOfBookConstraint::EDITION_UNKNOWN],
            ],
            fn () => $this->createValidator()->validate(
                $this->anyCurrentUser(),
                new CreateUserBookDataInput(1, 2, ReadingStatusRegistry::READ),
                $userBook->book,
                $otherEdition,
                $userBook,
            ),
        );
    }

    public function testUpdateLetsAnEditionOfTheBookARatingAndAReviewThrough(): void
    {
        $this->expectNotToPerformAssertions();
        $userBook = $this->readingOf($this->anyCurrentUser())->userBook;

        $this->updateValidator()->validate($this->anyCurrentUser(), $userBook, new UpdateUserBookDataInput(1, 10, 'Immense.'), $userBook->edition);
        $this->updateValidator()->validate($this->anyCurrentUser(), $userBook, new UpdateUserBookDataInput(1), $userBook->edition);
    }

    public function testUpdateRefusesARatingOutOfOneToTenAndAnEditionLeftOut(): void
    {
        $userBook = $this->readingOf($this->anyCurrentUser())->userBook;

        $this->assertRefused(
            UpdateUserBookValidator::ERROR_CODE,
            ['editionId' => ['edition_required'], 'rating' => ['rating_invalid']],
            fn () => $this->updateValidator()->validate($this->anyCurrentUser(), $userBook, new UpdateUserBookDataInput(null, 11), null),
        );
        $this->assertRefused(
            UpdateUserBookValidator::ERROR_CODE,
            ['rating' => ['rating_invalid']],
            fn () => $this->updateValidator()->validate($this->anyCurrentUser(), $userBook, new UpdateUserBookDataInput(1, 0), $userBook->edition),
        );
    }

    public function testUpdateRefusesAnEditionOfAnotherBook(): void
    {
        $userBook = $this->readingOf($this->anyCurrentUser())->userBook;
        $otherBook = new BookDataModel();
        $otherBook->id = 2;
        $otherEdition = new EditionDataModel();
        $otherEdition->book = $otherBook;

        $this->assertRefused(
            UpdateUserBookValidator::ERROR_CODE,
            ['editionId' => [EditionOfBookConstraint::EDITION_UNKNOWN]],
            fn () => $this->updateValidator()->validate($this->anyCurrentUser(), $userBook, new UpdateUserBookDataInput(2), $otherEdition),
        );
    }

    public function testUpdateRefusesAnEditionShorterThanThePageOfTheReadingEnCours(): void
    {
        $reading = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READING, 300);
        $reading->currentPosition = 250;
        $shorter = new EditionDataModel();
        $shorter->format = EditionFormatRegistry::PRINT;
        $shorter->id = 2;
        $shorter->book = $reading->userBook->book;
        $shorter->pageCount = 200;

        $this->assertRefused(
            UpdateUserBookValidator::ERROR_CODE,
            ['editionId' => [EditionFitsReadingsConstraint::EDITION_TOO_SHORT]],
            fn () => $this->updateValidator()->validate($this->anyCurrentUser(), $reading->userBook, new UpdateUserBookDataInput(2), $shorter),
        );
    }

    public function testReadingAgainLetsABookWhoseReadingsAreEndedThrough(): void
    {
        $this->expectNotToPerformAssertions();

        foreach (ReadingStatusRegistry::ENDED as $status) {
            $userBook = $this->readingOf($this->anyCurrentUser(), $status)->userBook;
            $this->readingValidator()->validate($this->anyCurrentUser(), $userBook, new CreateReadingDataInput(ReadingStatusRegistry::READING));
        }
    }

    public function testReadingAgainRefusesABookStillOpenAndAStatusLeftOutAtOnce(): void
    {
        $userBook = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::TO_READ)->userBook;

        $this->assertRefused(
            CreateReadingValidator::ERROR_CODE,
            ['status' => ['status_required'], 'id' => [NoOtherOpenReadingConstraint::READING_STILL_OPEN]],
            fn () => $this->readingValidator()->validate($this->anyCurrentUser(), $userBook, new CreateReadingDataInput()),
        );
    }

    /** Read again, the book is in hand: « Envie » is where a book starts, not a new reading. */
    public function testReadingAgainRefusesAReadingWanted(): void
    {
        $userBook = $this->readingOf($this->anyCurrentUser(), ReadingStatusRegistry::READ)->userBook;

        $this->assertRefused(
            CreateReadingValidator::ERROR_CODE,
            ['status' => ['status_invalid']],
            fn () => $this->readingValidator()->validate($this->anyCurrentUser(), $userBook, new CreateReadingDataInput(ReadingStatusRegistry::WISHLIST)),
        );
    }

    /** Someone else's library book: refused on that alone, whatever else the call carries. */
    public function testEveryChangeRefusesSomeoneElsesLibraryBook(): void
    {
        $notAllowed = ['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]];
        $theirs = $this->readingOf($this->currentUser(99))->userBook;
        $me = $this->anyCurrentUser();

        $this->assertRefused(UpdateUserBookValidator::ERROR_CODE, $notAllowed, fn () => $this->updateValidator()->validate($me, $theirs, new UpdateUserBookDataInput(), null));
        $this->assertRefused(DeleteUserBookValidator::ERROR_CODE, $notAllowed, fn () => (new DeleteUserBookValidator())->validate($me, $theirs));
        $this->assertRefused(CreateReadingValidator::ERROR_CODE, $notAllowed, fn () => $this->readingValidator()->validate($me, $theirs, new CreateReadingDataInput()));
    }

    private function createValidator(): CreateUserBookValidator
    {
        return new CreateUserBookValidator($this->symfonyValidator);
    }

    private function updateValidator(): UpdateUserBookValidator
    {
        return new UpdateUserBookValidator($this->symfonyValidator);
    }

    private function readingValidator(): CreateReadingValidator
    {
        return new CreateReadingValidator($this->symfonyValidator);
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
