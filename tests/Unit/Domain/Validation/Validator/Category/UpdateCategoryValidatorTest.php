<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Validator\Category;

use App\Domain\DTO\DataModel\Category\CategoryDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Category\UpdateCategoryDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Validation\Constraint\Category\CategoryEditableConstraint;
use App\Domain\Validation\Validator\Category\UpdateCategoryValidator;
use App\Tests\CurrentUserTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class UpdateCategoryValidatorTest extends TestCase
{
    use CurrentUserTrait;

    private UpdateCategoryValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new UpdateCategoryValidator(
            Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator(),
        );
    }

    public function testItAcceptsRenamingAPersonalCategory(): void
    {
        $this->validator->validate($this->anyCurrentUser(), new UpdateCategoryDataInput('Sport', StatRegistry::SPIRIT), $this->buildPersonal(1), null, null);

        $this->expectNotToPerformAssertions();
    }

    public function testACategoryMayKeepItsOwnLabel(): void
    {
        $category = $this->buildPersonal(7);

        $this->validator->validate($this->anyCurrentUser(), new UpdateCategoryDataInput('Sport', StatRegistry::SPIRIT), $category, null, $category);

        $this->expectNotToPerformAssertions();
    }

    public function testItRefusesToRenameAReferenceCategory(): void
    {
        $category = new CategoryDataModel();
        $category->id = 1;
        $category->owner = null;

        try {
            $this->validator->validate($this->anyCurrentUser(), new UpdateCategoryDataInput('Maison', StatRegistry::SPIRIT), $category, null, null);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(UpdateCategoryValidator::ERROR_CODE, $exception->errorCode);
            self::assertContains(CategoryEditableConstraint::CATEGORY_NOT_EDITABLE, $exception->violations['id']);
        }
    }

    public function testItAccumulatesEveryViolation(): void
    {
        $reference = new CategoryDataModel();
        $reference->id = 1;
        $reference->owner = null;

        try {
            $this->validator->validate($this->anyCurrentUser(), new UpdateCategoryDataInput('', StatRegistry::SPIRIT), $reference, $reference, null);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('label', $exception->violations);
            self::assertArrayHasKey('id', $exception->violations);
        }
    }

    private function buildPersonal(int $id): CategoryDataModel
    {
        $category = new CategoryDataModel();
        $category->id = $id;
        $category->label = 'Sport';
        $category->owner = new UserDataModel();

        return $category;
    }
}
