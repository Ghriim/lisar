<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Gateway\Provider\Arithmetic\ArithmeticQuestionProviderGateway;
use App\Fixtures\User\UserFixtures;
use Doctrine\ORM\EntityManagerInterface;
use LogicException;

/** Reaching the seeded accounts of the mental arithmetic tests, and what was persisted. */
trait ArithmeticTestTrait
{
    private function alice(): UserDataModel
    {
        return $this->currentUser($this->getReference(UserFixtures::ALICE, UserDataModel::class)->id ?? throw new LogicException('Alice was not seeded.'));
    }

    /** An active account that never played: someone else, for Alice's sessions. */
    private function admin(): UserDataModel
    {
        return $this->currentUser($this->getReference(UserFixtures::ADMIN, UserDataModel::class)->id ?? throw new LogicException('The admin was not seeded.'));
    }

    /** Re-read through the gateway, the unit of work cleared: what was really persisted. */
    private function rereadQuestion(int $questionId): ArithmeticQuestionDataModel
    {
        self::getContainer()->get(EntityManagerInterface::class)->clear();

        return self::getContainer()->get(ArithmeticQuestionProviderGateway::class)->findOneById($questionId) ?? throw new LogicException('No such calculation.');
    }
}
