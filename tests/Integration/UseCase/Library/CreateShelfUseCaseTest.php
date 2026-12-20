<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Library;

use App\Domain\DTO\Input\Library\CreateShelfDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Library\ShelfNameAvailableConstraint;
use App\Domain\Validation\Validator\Library\CreateShelfValidator;
use App\Fixtures\Library\ShelfFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Library\CreateShelfUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CreateShelfUseCaseTest extends KernelTestCase
{
    use LibraryTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private CreateShelfUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(CreateShelfUseCase::class);
        $this->loadFixtures(ShelfFixtures::class);
    }

    /** Hers, empty, its name trimmed. */
    public function testItCreatesAShelfOfTheCallersOwn(): void
    {
        $output = $this->useCase->execute($this->alice(), new CreateShelfDataInput('  À offrir '));

        self::assertSame('À offrir', $output->name);
        $shelf = $this->rereadShelf($output->id);
        self::assertSame(['À offrir', $this->alice()->id], [$shelf?->name, $shelf?->owner->id]);
    }

    public function testItRefusesTheNameOfAnotherOfHerShelvesWhateverItsCase(): void
    {
        try {
            $this->useCase->execute($this->alice(), new CreateShelfDataInput('classiques'));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(CreateShelfValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame(['name' => [ShelfNameAvailableConstraint::SHELF_NAME_ALREADY_USED]], $exception->violations);
        }
    }

    /** Someone else's shelf of that name is theirs: it bars nothing. */
    public function testAnotherAccountsShelvesBarNothing(): void
    {
        self::assertSame('Classiques', $this->useCase->execute($this->admin(), new CreateShelfDataInput('Classiques'))->name);
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, new CreateShelfDataInput('À offrir')));
    }
}
