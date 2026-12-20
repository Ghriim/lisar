<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Persister\Arithmetic;

use App\Domain\DTO\DataModel\Arithmetic\ArithmeticQuestionDataModel;

interface ArithmeticQuestionPersisterGateway
{
    public function create(ArithmeticQuestionDataModel $question): ArithmeticQuestionDataModel;

    /** Raises ArithmeticQuestionUpdatedEvent. */
    public function update(ArithmeticQuestionDataModel $question): ArithmeticQuestionDataModel;
}
