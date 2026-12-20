<?php

declare(strict_types=1);

namespace App\Infrastructure\Persister\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;
use App\Domain\Gateway\Persister\Arithmetic\ArithmeticSessionPersisterGateway;
use App\Infrastructure\Persister\AbstractBaseMysqlPersister;

/**
 * Raises nothing: what a session earns is its calculations'.
 *
 * @extends AbstractBaseMysqlPersister<ArithmeticSessionDataModel>
 */
final class ArithmeticSessionPersister extends AbstractBaseMysqlPersister implements ArithmeticSessionPersisterGateway
{
    public function create(ArithmeticSessionDataModel $session): ArithmeticSessionDataModel
    {
        return $this->persistCreate($session);
    }

    public function update(ArithmeticSessionDataModel $session): ArithmeticSessionDataModel
    {
        return $this->persistUpdate($session);
    }
}
