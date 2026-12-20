<?php

declare(strict_types=1);

namespace App\Domain\Factory\DataModelFactory\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use DateTimeImmutable;

final readonly class ArithmeticQuestionDataModelFactory
{
    /** A calculation put to a session at that instant, unanswered. */
    public function build(ArithmeticSessionDataModel $session, string $expression, int $answerInTenths, DateTimeImmutable $askedAt): ArithmeticQuestionDataModel
    {
        $question = new ArithmeticQuestionDataModel();
        $question->session = $session;
        $question->expression = $expression;
        $question->answerInTenths = $answerInTenths;
        $question->askedAt = $askedAt;

        return $question;
    }
}
