<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticSessionDataModel;

interface ArithmeticSessionPersisterGateway
{
    public function create(ArithmeticSessionDataModel $session): ArithmeticSessionDataModel;

    public function update(ArithmeticSessionDataModel $session): ArithmeticSessionDataModel;
}
