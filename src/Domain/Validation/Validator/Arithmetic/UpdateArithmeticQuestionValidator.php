<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Arithmetic\UpdateArithmeticQuestionDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Arithmetic\ArithmeticQuestionOpenConstraint;
use App\Domain\Validation\Constraint\Common\IsOwnerConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;
use DateTimeImmutable;

/**
 * What `UpdateArithmeticQuestionUseCase` checks before it acts: that the calculation is the
 * caller's, still unanswered, its session not over, and the answer a number.
 *
 * @extends AbstractBaseValidator<UpdateArithmeticQuestionDataInput>
 */
final readonly class UpdateArithmeticQuestionValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'update_arithmetic_question_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, ArithmeticQuestionDataModel $question, UpdateArithmeticQuestionDataInput $input, DateTimeImmutable $now): void
    {
        $access = IsOwnerConstraint::validate($currentUser, $question->session->owner);
        if ([] !== $access) {
            throw new ValidationException(self::ERROR_CODE, $access);
        }

        $violations = $this->getViolations($input);
        $violations = ArithmeticQuestionOpenConstraint::validate($question, $now, $violations);

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
