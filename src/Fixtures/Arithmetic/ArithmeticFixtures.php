<?php

declare(strict_types=1);

namespace App\Fixtures\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Factory\DataModelFactory\Arithmetic\ArithmeticQuestionDataModelFactory;
use App\Domain\Factory\DataModelFactory\Arithmetic\ArithmeticSessionDataModelFactory;
use App\Domain\Gateway\Persister\Arithmetic\ArithmeticQuestionPersisterGateway;
use App\Domain\Gateway\Persister\Arithmetic\ArithmeticSessionPersisterGateway;
use App\Fixtures\User\UserFixtures;
use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

use function sprintf;

/**
 * Alice's mental arithmetic: a session at level 1 with 18 right answers out of 20 — which opens
 * level 2 —, then one at level 2 with 9 out of 11, level 3 still locked. Bob has played none.
 *
 * Created as they stand, as the readings are: their right answers earned nothing here — the
 * experience gains are the gamification fixtures' to set.
 */
final class ArithmeticFixtures extends Fixture implements DependentFixtureInterface
{
    public const string ALICE_LEVEL_1 = 'arithmetic-session-alice-level-1';
    public const string ALICE_LEVEL_2 = 'arithmetic-session-alice-level-2';

    private const int TENTH = 10;

    public function __construct(
        private readonly ArithmeticSessionDataModelFactory $sessionFactory,
        private readonly ArithmeticSessionPersisterGateway $sessionPersisterGateway,
        private readonly ArithmeticQuestionDataModelFactory $questionFactory,
        private readonly ArithmeticQuestionPersisterGateway $questionPersisterGateway,
    ) {
    }

    /** @return list<class-string<Fixture>> */
    public function getDependencies(): array
    {
        return [UserFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $alice = $this->getReference(UserFixtures::ALICE, UserDataModel::class);

        $this->addReference(self::ALICE_LEVEL_1, $this->session($alice, 1, new DateTimeImmutable('2026-12-18 18:00:00'), 18, 2));
        $this->addReference(self::ALICE_LEVEL_2, $this->session($alice, 2, new DateTimeImmutable('2026-12-19 19:00:00'), 9, 2));
    }

    /** A session over, its calculations answered — right ones first, then wrong ones —, one every 3 seconds. */
    private function session(UserDataModel $owner, int $level, DateTimeImmutable $startedAt, int $right, int $wrong): ArithmeticSessionDataModel
    {
        $session = $this->sessionFactory->build($owner, $level, $startedAt);
        $session->rightAnswerCount = $right;
        $session->answerCount = $right + $wrong;
        $this->sessionPersisterGateway->create($session);

        for ($index = 0; $index < $right + $wrong; ++$index) {
            $askedAt = $startedAt->modify(sprintf('+%d seconds', 3 * $index));
            $question = $this->questionFactory->build($session, sprintf('%d + %d', $index + 2, $level), ($index + 2 + $level) * self::TENTH, $askedAt);
            $question->isRight = $index < $right;
            $question->givenAnswerInTenths = $question->answerInTenths + (true === $question->isRight ? 0 : self::TENTH);
            $question->answeredAt = $askedAt->modify('+2 seconds');
            $this->questionPersisterGateway->create($question);
        }

        return $session;
    }
}
