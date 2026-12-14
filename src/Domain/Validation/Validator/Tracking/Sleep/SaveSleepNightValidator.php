<?php

declare(strict_types=1);

namespace App\Domain\Validation\Validator\Tracking\Sleep;

use App\Domain\DataTransformer\TimeDataTransformer;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\DTO\Input\Tracking\Sleep\SaveSleepNightDataInput;
use App\Domain\Evaluator\DurationEvaluator;
use App\Domain\Exception\ValidationException;
use App\Domain\Factory\ValueObjectFactory\SleepWindowValueObjectFactory;
use App\Domain\Validation\Constraint\Tracking\Sleep\SleepDurationConstraint;
use App\Domain\Validation\Validator\AbstractBaseValidator;
use DateTimeImmutable;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @extends AbstractBaseValidator<SaveSleepNightDataInput>
 */
final readonly class SaveSleepNightValidator extends AbstractBaseValidator
{
    public const string ERROR_CODE = 'save_sleep_night_invalid';

    public function __construct(
        ValidatorInterface $validator,
        private SleepWindowValueObjectFactory $sleepWindowValueObjectFactory,
        private DurationEvaluator $durationEvaluator,
    ) {
        parent::__construct($validator);
    }

    /**
     * @param DateTimeImmutable $wakingDay the day in progress, which is the day being written to
     *
     * @throws ValidationException
     */
    public function validate(UserDataModel $currentUser, SaveSleepNightDataInput $input, DateTimeImmutable $wakingDay): void
    {
        $violations = $this->getViolations($input);

        $bedtimeInMinutes = TimeDataTransformer::timeStringToMinutes($input->bedtime);
        $wakeUpInMinutes = TimeDataTransformer::timeStringToMinutes($input->wakeUpTime);

        // The duration can only be judged once both times are well-formed. When they are not,
        // saying so is the only useful thing to say: a duration computed from a malformed time
        // would report a second violation about a number nobody typed.
        if (null !== $bedtimeInMinutes && null !== $wakeUpInMinutes) {
            $window = $this->sleepWindowValueObjectFactory->buildOne($wakingDay, $bedtimeInMinutes, $wakeUpInMinutes);

            $violations = SleepDurationConstraint::validate(
                $this->durationEvaluator->evaluate($window->bedtimeAt, $window->wakeUpAt),
                $violations,
            );
        }

        if (false === empty($violations)) {
            throw new ValidationException(self::ERROR_CODE, $violations);
        }
    }
}
