<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\Arithmetic;

use App\Domain\DataTransformer\DateDataTransformer;
use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\DTO\Output\Arithmetic\ArithmeticQuestionDataOutput;
use App\Domain\DTO\Output\Arithmetic\ArithmeticSessionDataOutput;
use App\Domain\DTO\Output\PaginatedListDataOutput;
use App\Domain\Registry\Arithmetic\ArithmeticLevelRegistry;

use function sprintf;

final readonly class ArithmeticSessionOutputFactory
{
    private const int TENTH = 10;

    /**
     * @param list<ArithmeticSessionDataModel> $sessions
     * @param array<int, int>                  $experienceBySession session id => experience
     *
     * @return PaginatedListDataOutput<ArithmeticSessionDataOutput>
     */
    public function buildPaginated(array $sessions, array $experienceBySession, int $total, int $page, int $perPage): PaginatedListDataOutput
    {
        /** @var PaginatedListDataOutput<ArithmeticSessionDataOutput> $output */
        $output = new PaginatedListDataOutput();
        foreach ($sessions as $session) {
            $output->items[] = $this->buildOne($session, $experienceBySession[(int) $session->id] ?? 0);
        }
        $output->total = $total;
        $output->page = $page;
        $output->perPage = $perPage;

        return $output;
    }

    public function buildOne(ArithmeticSessionDataModel $session, int $experience, ?ArithmeticQuestionDataModel $correction = null, ?ArithmeticQuestionDataModel $question = null): ArithmeticSessionDataOutput
    {
        $output = new ArithmeticSessionDataOutput();
        $output->id = (int) $session->id;
        $output->level = $session->level;
        $output->startedAt = (string) DateDataTransformer::dateToString($session->startedAt);
        $output->endsAt = (string) DateDataTransformer::dateToString($session->startedAt->modify(sprintf('+%d seconds', ArithmeticLevelRegistry::SESSION_SECONDS)));
        $output->rightAnswerCount = $session->rightAnswerCount;
        $output->answerCount = $session->answerCount;
        $output->experience = $experience;
        $output->correction = null !== $correction ? $this->buildQuestion($correction) : null;
        $output->question = null !== $question ? $this->buildQuestion($question) : null;

        return $output;
    }

    /** Its result only once answered: a calculation to solve does not come with its answer. */
    private function buildQuestion(ArithmeticQuestionDataModel $question): ArithmeticQuestionDataOutput
    {
        $output = new ArithmeticQuestionDataOutput();
        $output->id = (int) $question->id;
        $output->expression = $question->expression;
        if (null !== $question->answeredAt) {
            $output->answer = $question->answerInTenths / self::TENTH;
            $output->givenAnswer = null !== $question->givenAnswerInTenths ? $question->givenAnswerInTenths / self::TENTH : null;
            $output->isRight = $question->isRight;
        }

        return $output;
    }
}
