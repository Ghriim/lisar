<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Validator\Library;

use App\Domain\DTO\DataModel\Library\ShelfDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Library\CreateShelfDataInput;
use App\Domain\DTO\Input\Library\UpdateShelfDataInput;
use App\Domain\DTO\Input\Library\UpdateUserBookShelvesDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Constraint\Library\ShelfNameAvailableConstraint;
use App\Domain\Validation\Constraint\Library\ShelvesOfOwnerConstraint;
use App\Domain\Validation\Validator\Library\CreateShelfValidator;
use App\Domain\Validation\Validator\Library\DeleteShelfValidator;
use App\Domain\Validation\Validator\Library\ListShelvesValidator;
use App\Domain\Validation\Validator\Library\UpdateShelfValidator;
use App\Domain\Validation\Validator\Library\UpdateUserBookShelvesValidator;
use App\Tests\CurrentUserTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ShelfValidatorsTest extends TestCase
{
    use CurrentUserTrait;

    private ValidatorInterface $symfonyValidator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->symfonyValidator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    public function testListLetsAnyoneThrough(): void
    {
        $this->expectNotToPerformAssertions();

        (new ListShelvesValidator())->validate($this->anyCurrentUser());
    }

    public function testCreateLetsANewNameThrough(): void
    {
        $this->expectNotToPerformAssertions();

        (new CreateShelfValidator($this->symfonyValidator))->validate($this->anyCurrentUser(), new CreateShelfDataInput('Vacances 2027'), null);
    }

    /** Blank once trimmed, or longer than the column: the name alone is said, its availability is moot. */
    public function testCreateRefusesABlankOrTooLongName(): void
    {
        $this->assertRefused(CreateShelfValidator::ERROR_CODE, ['name' => ['name_required']], fn () => (new CreateShelfValidator($this->symfonyValidator))->validate($this->anyCurrentUser(), new CreateShelfDataInput('   '), $this->shelfOf($this->anyCurrentUser())));
        $this->assertRefused(CreateShelfValidator::ERROR_CODE, ['name' => ['name_too_long']], fn () => (new CreateShelfValidator($this->symfonyValidator))->validate($this->anyCurrentUser(), new CreateShelfDataInput(str_repeat('a', 51)), null));
    }

    public function testCreateRefusesTheNameOfAnotherOfTheirShelves(): void
    {
        $this->assertRefused(
            CreateShelfValidator::ERROR_CODE,
            ['name' => [ShelfNameAvailableConstraint::SHELF_NAME_ALREADY_USED]],
            fn () => (new CreateShelfValidator($this->symfonyValidator))->validate($this->anyCurrentUser(), new CreateShelfDataInput('Classiques'), $this->shelfOf($this->anyCurrentUser())),
        );
    }

    public function testUpdateLetsAShelfKeepItsOwnName(): void
    {
        $this->expectNotToPerformAssertions();
        $shelf = $this->shelfOf($this->anyCurrentUser());

        $this->updateValidator()->validate($this->anyCurrentUser(), $shelf, new UpdateShelfDataInput('Classiques'), $shelf);
    }

    public function testUpdateRefusesTheNameOfAnotherOfTheirShelves(): void
    {
        $shelf = $this->shelfOf($this->anyCurrentUser());
        $other = $this->shelfOf($this->anyCurrentUser());
        $other->id = 8;

        $this->assertRefused(
            UpdateShelfValidator::ERROR_CODE,
            ['name' => [ShelfNameAvailableConstraint::SHELF_NAME_ALREADY_USED]],
            fn () => $this->updateValidator()->validate($this->anyCurrentUser(), $shelf, new UpdateShelfDataInput('Classiques'), $other),
        );
    }

    public function testDeleteLetsTheirShelfThrough(): void
    {
        $this->expectNotToPerformAssertions();

        (new DeleteShelfValidator())->validate($this->anyCurrentUser(), $this->shelfOf($this->anyCurrentUser()));
    }

    public function testShelvingLetsTheirShelvesThrough(): void
    {
        $this->expectNotToPerformAssertions();
        $userBook = $this->readingOf($this->anyCurrentUser())->userBook;

        $this->shelvesValidator()->validate($this->anyCurrentUser(), $userBook, new UpdateUserBookShelvesDataInput([7]), [$this->shelfOf($this->anyCurrentUser())]);
        $this->shelvesValidator()->validate($this->anyCurrentUser(), $userBook, new UpdateUserBookShelvesDataInput([]), []);
    }

    public function testShelvingRefusesAShelfNotFoundAmongTheirs(): void
    {
        $this->assertRefused(
            UpdateUserBookShelvesValidator::ERROR_CODE,
            ['shelfIds' => [ShelvesOfOwnerConstraint::SHELF_UNKNOWN]],
            fn () => $this->shelvesValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser())->userBook, new UpdateUserBookShelvesDataInput([7, 99]), [$this->shelfOf($this->anyCurrentUser())]),
        );
    }

    /** An id of the wrong shape is said once, by its shape. */
    public function testShelvingRefusesAnIdThatIsNoNumber(): void
    {
        $this->assertRefused(
            UpdateUserBookShelvesValidator::ERROR_CODE,
            ['shelfIds[0]' => ['shelf_invalid']],
            fn () => $this->shelvesValidator()->validate($this->anyCurrentUser(), $this->readingOf($this->anyCurrentUser())->userBook, new UpdateUserBookShelvesDataInput(['seven']), []), // @phpstan-ignore argument.type
        );
    }

    /** Someone else's shelf or library book: refused on that alone, whatever else the call carries. */
    public function testEveryChangeRefusesSomeoneElses(): void
    {
        $notAllowed = ['currentUser' => [IsOwnerConstraint::NOT_ALLOWED]];
        $me = $this->anyCurrentUser();
        $theirShelf = $this->shelfOf($this->currentUser(99));

        $this->assertRefused(UpdateShelfValidator::ERROR_CODE, $notAllowed, fn () => $this->updateValidator()->validate($me, $theirShelf, new UpdateShelfDataInput(''), null));
        $this->assertRefused(DeleteShelfValidator::ERROR_CODE, $notAllowed, fn () => (new DeleteShelfValidator())->validate($me, $theirShelf));
        $this->assertRefused(
            UpdateUserBookShelvesValidator::ERROR_CODE,
            $notAllowed,
            fn () => $this->shelvesValidator()->validate($me, $this->readingOf($this->currentUser(99))->userBook, new UpdateUserBookShelvesDataInput([99]), []),
        );
    }

    private function shelfOf(UserDataModel $owner): ShelfDataModel
    {
        $shelf = new ShelfDataModel();
        $shelf->id = 7;
        $shelf->owner = $owner;
        $shelf->name = 'Classiques';

        return $shelf;
    }

    private function updateValidator(): UpdateShelfValidator
    {
        return new UpdateShelfValidator($this->symfonyValidator);
    }

    private function shelvesValidator(): UpdateUserBookShelvesValidator
    {
        return new UpdateUserBookShelvesValidator($this->symfonyValidator);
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
