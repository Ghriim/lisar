<?php

declare(strict_types=1);

namespace App\Infrastructure\Repository\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;
use App\Domain\Gateway\Provider\Arithmetic\ArithmeticQuestionProviderGateway;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ArithmeticQuestionDataModel>
 */
final class ArithmeticQuestionRepository extends ServiceEntityRepository implements ArithmeticQuestionProviderGateway
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ArithmeticQuestionDataModel::class);
    }

    public function findOneById(int $id): ?ArithmeticQuestionDataModel
    {
        return $this->createQueryBuilder('question')
            ->addSelect('session', 'owner')
            ->join('question.session', 'session')
            ->join('session.owner', 'owner')
            ->andWhere('question.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
