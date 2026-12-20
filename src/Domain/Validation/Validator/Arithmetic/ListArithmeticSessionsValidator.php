<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Arithmetic;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Arithmetic\ListArithmeticSessionsDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Validator\AbstractBaseValidator;

/**
 * The pagination bounds.
 *
 * @extends AbstractBaseValidator<ListArithmeticSessionsDataInput>
 */
final readonly class ListArithmeticSessionsValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'list_arithmetic_sessions_invalid';

    /**
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, ListArithmeticSessionsDataInput $input): void
    {
        $violations = $this->getViolations($input);

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
