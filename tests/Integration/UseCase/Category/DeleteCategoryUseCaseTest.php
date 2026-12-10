<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Category;

use App\Domain\DTO\DataModel\Category\CategoryDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Category\CreateCategoryDataInput;
use App\Domain\DTO\Input\Todo\CreateTaskDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Gateway\Provider\Category\CategoryProviderGateway;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Validation\Constraint\Category\CategoryEditableConstraint;
use App\Domain\Validation\Constraint\Category\CategoryUnusedConstraint;
use App\Domain\Validation\Validator\Category\DeleteCategoryValidator;
use App\Fixtures\Category\CategoryFixtures;
use App\Fixtures\User\UserFixtures;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Category\CreateCategoryUseCase;
use App\UseCase\Category\DeleteCategoryUseCase;
use App\UseCase\Todo\CreateTaskUseCase;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class DeleteCategoryUseCaseTest extends KernelTestCase
{
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private DeleteCategoryUseCase $useCase;
    private CategoryProviderGateway $categoryProviderGateway;
    private UserDataModel $alice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(DeleteCategoryUseCase::class);
        $this->categoryProviderGateway = self::getContainer()->get(CategoryProviderGateway::class);

        $this->loadFixtures(CategoryFixtures::class);

        $this->alice = $this->getReference(UserFixtures::ALICE, UserDataModel::class);
    }

    public function testItDeletesAnEmptyPersonalCategory(): void
    {
        $category = self::getContainer()->get(CreateCategoryUseCase::class)
            ->execute($this->currentUser($this->aliceId()), new CreateCategoryDataInput('Sport', StatRegistry::SPIRIT));

        $this->useCase->execute($this->currentUser($this->aliceId()), $category->id);

        self::assertNull($this->categoryProviderGateway->findOneById($category->id));
    }

    public function testItRefusesACategoryATaskStillSitsIn(): void
    {
        $category = self::getContainer()->get(CreateCategoryUseCase::class)
            ->execute($this->currentUser($this->aliceId()), new CreateCategoryDataInput('Sport', StatRegistry::SPIRIT));

        self::getContainer()->get(CreateTaskUseCase::class)->execute(
            $this->currentUser($this->aliceId()),
            new CreateTaskDataInput('Courir', categoryId: $category->id),
        );

        try {
            $this->useCase->execute($this->currentUser($this->aliceId()), $category->id);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(DeleteCategoryValidator::ERROR_CODE, $exception->errorCode);
            self::assertContains(CategoryUnusedConstraint::CATEGORY_IN_USE, $exception->violations['id']);
        }

        self::assertNotNull($this->categoryProviderGateway->findOneById($category->id));
    }

    public function testItRefusesAReferenceCategory(): void
    {
        $home = $this->getReference(CategoryFixtures::HOME, CategoryDataModel::class);

        try {
            $this->useCase->execute($this->currentUser($this->aliceId()), $home->id ?? 0);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertContains(CategoryEditableConstraint::CATEGORY_NOT_EDITABLE, $exception->violations['id']);
        }
    }

    public function testAnotherAccountsCategoryIsSimplyNotFound(): void
    {
        $category = $this->getReference(CategoryFixtures::ALICE_SIDE_PROJECT, CategoryDataModel::class);
        $admin = $this->getReference(UserFixtures::ADMIN, UserDataModel::class);

        $this->expectException(DataModelNotFoundException::class);

        $this->useCase->execute($this->currentUser($admin->id ?? 0), $category->id ?? 0);
    }

    public function testDeletingACategoryStaysWithinItsQueryBudget(): void
    {
        $aliceId = $this->aliceId();
        $categoryId = self::getContainer()->get(CreateCategoryUseCase::class)
            ->execute($this->currentUser($aliceId), new CreateCategoryDataInput('Sport', StatRegistry::SPIRIT))->id;

        $this->assertQueryCountAtMost(
            fn () => $this->currentUser($aliceId),
            fn (UserDataModel $currentUser) => $this->useCase->execute($currentUser, $categoryId),
        );
    }

    private function aliceId(): int
    {
        return $this->alice->id ?? throw new LogicException('Alice was not seeded.');
    }
}
