<?php

declare(strict_types=1);

namespace App\Infrastructure\EventHandler\Gamification;

use App\Domain\DTO\Event\Arithmetic\ArithmeticQuestionUpdatedEvent;
use App\Domain\DTO\Event\EventInterface;
use App\Domain\Evaluator\Gamification\ArithmeticXpEvaluator;
use App\Domain\Gateway\Persister\Gamification\ExperienceGainPersisterGateway;
use App\Infrastructure\EventHandler\EventHandlerInterface;
use LogicException;

use function sprintf;

/** A calculation answered right earns what ArithmeticXpEvaluator gives it — nothing, past the day's ceiling. */
final readonly class EarnArithmeticExperienceEventHandler implements EventHandlerInterface
{
    public function __construct(
        private ArithmeticXpEvaluator $arithmeticXpEvaluator,
        private ExperienceGainPersisterGateway $experienceGainPersisterGateway,
    ) {
    }

    public static function getSupportedEvents(): array
    {
        return [ArithmeticQuestionUpdatedEvent::class];
    }

    public function handle(EventInterface $event): void
    {
        if (false === $event instanceof ArithmeticQuestionUpdatedEvent) {
            throw new LogicException(sprintf('%s does not handle %s.', self::class, $event::class));
        }

        if (false === $event->answersRight) {
            return;
        }

        foreach ($this->arithmeticXpEvaluator->evaluate($event->question) as $gain) {
            $this->experienceGainPersisterGateway->create($gain);
        }
    }
}
