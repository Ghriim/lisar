<?php

declare(strict_types=1);

namespace App\Domain\Validation\Constraint\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\Registry\Arithmetic\ArithmeticLevelRegistry;
use DateTimeImmutable;

use function sprintf;

/**
 * A calculation takes one answer, within its session's 60 seconds: one answered already, or one
 * whose session is over, takes no other.
 */
final readonly class ArithmeticQuestionOpenConstraint
{
    public const string QUESTION_ALREADY_ANSWERED = 'question_already_answered';
    public const string SESSION_OVER = 'session_over';

    /**
     * @param array<string, list<string>> $violations
     *
     * @return array<string, list<string>>
     */
    public static function validate(ArithmeticQuestionDataModel $question, DateTimeImmutable $now, array $violations = []): array
    {
        if (null !== $question->answeredAt) {
            $violations['id'][] = self::QUESTION_ALREADY_ANSWERED;
        } elseif ($now > $question->session->startedAt->modify(sprintf('+%d seconds', ArithmeticLevelRegistry::SESSION_SECONDS))) {
            $violations['id'][] = self::SESSION_OVER;
        }

        return $violations;
    }
}
