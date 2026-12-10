<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Category;

use App\Domain\DTO\DataModel\Category\CategoryDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Category\UpdateCategoryDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Gateway\Provider\Category\CategoryProviderGateway;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Validation\Constraint\Category\CategoryEditableConstraint;
use App\Domain\Validation\Constraint\Category\CategoryLabelAvailableConstraint;
use App\Fixtures\Category\CategoryFixtures;
use App\Fixtures\User\UserFixtures;
use App\Infrastructure\Exception\DataModelNotFoundException;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Category\UpdateCategoryUseCase;
use LogicException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class UpdateCategoryUseCaseTest extends KernelTestCase
{
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private UpdateCategoryUseCase $useCase;
    private CategoryProviderGateway $categoryProviderGateway;
    private UserDataModel $alice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(UpdateCategoryUseCase::class);
        $this->categoryProviderGateway = self::getContainer()->get(CategoryProviderGateway::class);

        $this->loadFixtures(CategoryFixtures::class);

        $this->alice = $this->getReference(UserFixtures::ALICE, UserDataModel::class);
    }

    public function testItRenamesTheAccountsOwnCategory(): void
    {
        $category = $this->getReference(CategoryFixtures::ALICE_SIDE_PROJECT, CategoryDataModel::class);

        $output = $this->useCase->execute(
            $this->currentUser($this->aliceId()),
            $category->id ?? 0,
            new UpdateCategoryDataInput('Projet perso', StatRegistry::INTELLIGENCE),
        );

        self::assertSame('Projet perso', $output->label);
        self::assertTrue($output->isPersonal);

        $reread = $this->categoryProviderGateway->findOneById($category->id ?? 0);
        self::assertNotNull($reread);
        self::assertSame('Projet perso', $reread->label);
        // Its fixture feeds Esprit: the update moves it.
        self::assertSame(StatRegistry::INTELLIGENCE, $reread->stat);
    }

    public function testACategoryMayKeepItsOwnLabel(): void
    {
        $category = $this->getReference(CategoryFixtures::ALICE_SIDE_PROJECT, CategoryDataModel::class);

        $output = $this->useCase->execute(
            $this->currentUser($this->aliceId()),
            $category->id ?? 0,
            new UpdateCategoryDataInput('Side project', StatRegistry::SPIRIT),
        );

        self::assertSame('Side project', $output->label);
    }

    public function testItRefusesToRenameAReferenceCategory(): void
    {
        $home = $this->getReference(CategoryFixtures::HOME, CategoryDataModel::class);

        try {
            $this->useCase->execute($this->currentUser($this->aliceId()), $home->id ?? 0, new UpdateCategoryDataInput('Maison', StatRegistry::SPIRIT));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertContains(CategoryEditableConstraint::CATEGORY_NOT_EDITABLE, $exception->violations['id']);
        }
    }

    public function testItRefusesALabelAlreadyTaken(): void
    {
        $category = $this->getReference(CategoryFixtures::ALICE_SIDE_PROJECT, CategoryDataModel::class);

        try {
            $this->useCase->execute($this->currentUser($this->aliceId()), $category->id ?? 0, new UpdateCategoryDataInput('Home', StatRegistry::SPIRIT));
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertContains(
                CategoryLabelAvailableConstraint::LABEL_ALREADY_USED,
                $exception->violations['label'],
            );
        }
    }

    public function testAnotherAccountsCategoryIsSimplyNotFound(): void
    {
        $category = $this->getReference(CategoryFixtures::ALICE_SIDE_PROJECT, CategoryDataModel::class);
        $admin = $this->getReference(UserFixtures::ADMIN, UserDataModel::class);

        $this->expectException(DataModelNotFoundException::class);

        $this->useCase->execute($this->currentUser($admin->id ?? 0), $category->id ?? 0, new UpdateCategoryDataInput('À moi', StatRegistry::SPIRIT));
    }

    public function testRenamingACategoryStaysWithinItsQueryBudget(): void
    {
        $aliceId = $this->aliceId();
        $categoryId = $this->getReference(CategoryFixtures::ALICE_SIDE_PROJECT, CategoryDataModel::class)->id ?? 0;

        $this->assertQueryCountAtMost(
            fn () => $this->currentUser($aliceId),
            fn (UserDataModel $currentUser) => $this->useCase->execute($currentUser, $categoryId, new UpdateCategoryDataInput('Startup', StatRegistry::SPIRIT)),
        );
    }

    private function aliceId(): int
    {
        return $this->alice->id ?? throw new LogicException('Alice was not seeded.');
    }
}
