<?php

declare(strict_types=1);

namespace App\Domain\Factory\OutputFactory\User;

use App\Domain\DTO\DataModel\User\SessionDataModel;
use App\Domain\DTO\Output\User\SessionDataOutput;
use App\Domain\Gateway\Contract\AccessTokenIssuerContractGateway;

final readonly class SessionOutputFactory
{
    public function __construct(private AccessTokenIssuerContractGateway $accessTokenIssuer)
    {
    }

    /**
     * @param string $refreshToken the raw token, which only ever exists in memory and in the
     *                             cookie the controller sets
     */
    public function buildOne(SessionDataModel $session, string $accessToken, string $refreshToken): SessionDataOutput
    {
        $output = new SessionDataOutput();
        $output->accessToken = $accessToken;
        $output->expiresIn = $this->accessTokenIssuer->getTtlInSeconds();
        $output->refreshToken = $refreshToken;
        $output->refreshTokenExpiresAt = $session->expiresAt;

        return $output;
    }
}
