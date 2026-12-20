<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Arithmetic;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Arithmetic\CreateArithmeticSessionDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Arithmetic\ArithmeticLevelUnlockedConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * What `CreateArithmeticSessionUseCase` checks before it acts: a level, one of the five, already
 * open to the caller.
 *
 * @extends AbstractBaseValidator<CreateArithmeticSessionDataInput>
 */
final readonly class CreateArithmeticSessionValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'create_arithmetic_session_invalid';

    /**
     * @param array<int, int> $records the caller's record at each level they played
     *
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, CreateArithmeticSessionDataInput $input, array $records): void
    {
        $violations = $this->getViolations($input);
        if (false === isset($violations['level']) && null !== $input->level) {
            $violations = ArithmeticLevelUnlockedConstraint::validate($input->level, $records, $violations);
        }

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
