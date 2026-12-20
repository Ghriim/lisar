<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\Event\Arithmetic\ArithmeticQuestionUpdatedEvent;
use App\Domain\Event\EventDispatcherInterface;
use App\Domain\Gateway\Persister\Arithmetic\ArithmeticQuestionPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @extends AbstractBaseMysqlPersister<ArithmeticQuestionDataModel>
 */
final class ArithmeticQuestionPersister extends AbstractBaseMysqlPersister implements ArithmeticQuestionPersisterGateway
{
    public function __construct(
        EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
    ) {
        parent::__construct($entityManager);
    }

    /** Created unanswered, or as it stands by a fixture: it raises nothing. */
    public function create(ArithmeticQuestionDataModel $question): ArithmeticQuestionDataModel
    {
        return $this->persistCreate($question);
    }

    public function update(ArithmeticQuestionDataModel $question): ArithmeticQuestionDataModel
    {
        // Read before the flush forgets it: a calculation answered right before earns no more.
        $answersRight = true === $question->isRight && true !== $this->originalValueOf($question, 'isRight');

        $this->inTransaction(function () use ($question, $answersRight): void {
            $this->persistUpdate($question);
            $this->eventDispatcher->dispatch(new ArithmeticQuestionUpdatedEvent($question, $answersRight));
        });

        return $question;
    }
}
