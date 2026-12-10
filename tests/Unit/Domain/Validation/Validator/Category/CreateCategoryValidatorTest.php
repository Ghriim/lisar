<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Validation\Validator\Category;

use App\Domain\DTO\DataModel\Category\CategoryDataModel;
use App\Domain\DTO\Input\Category\CreateCategoryDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Registry\Gamification\StatRegistry;
use App\Domain\Validation\Constraint\Category\CategoryLabelAvailableConstraint;
use App\Domain\Validation\Validator\Category\CreateCategoryValidator;
use App\Tests\CurrentUserTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class CreateCategoryValidatorTest extends TestCase
{
    use CurrentUserTrait;

    private CreateCategoryValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new CreateCategoryValidator(
            Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator(),
        );
    }

    public function testItAcceptsAFreeLabel(): void
    {
        $this->validator->validate($this->anyCurrentUser(), new CreateCategoryDataInput('Sport', StatRegistry::SPIRIT), null, null);

        $this->expectNotToPerformAssertions();
    }

    public function testItRejectsABlankLabel(): void
    {
        try {
            $this->validator->validate($this->anyCurrentUser(), new CreateCategoryDataInput('', StatRegistry::SPIRIT), null, null);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(CreateCategoryValidator::ERROR_CODE, $exception->errorCode);
            self::assertContains('label_required', $exception->violations['label']);
        }
    }

    /** The stat is what the category's tasks feed: only one of the six. */
    public function testItRejectsAnUnknownStat(): void
    {
        try {
            $this->validator->validate($this->anyCurrentUser(), new CreateCategoryDataInput('Sport', 'charisma'), null, null);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(['stat' => ['stat_unknown']], $exception->violations);
        }
    }

    public function testItRejectsALabelAlreadyUsed(): void
    {
        try {
            $this->validator->validate($this->anyCurrentUser(), new CreateCategoryDataInput('Home', StatRegistry::SPIRIT), new CategoryDataModel(), null);
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertContains(
                CategoryLabelAvailableConstraint::LABEL_ALREADY_USED,
                $exception->violations['label'],
            );
        }
    }
}
