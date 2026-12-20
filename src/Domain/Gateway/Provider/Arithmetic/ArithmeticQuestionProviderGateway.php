<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Provider\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;

interface ArithmeticQuestionProviderGateway
{
    /** A calculation, with its session and the session's owner. */
    public function findOneById(int $id): ?ArithmeticQuestionDataModel;
}
