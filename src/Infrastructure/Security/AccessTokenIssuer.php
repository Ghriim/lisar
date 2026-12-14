<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Domain\Gateway\Contract\AccessTokenIssuerContractGateway;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class AccessTokenIssuer implements AccessTokenIssuerContractGateway
{
    public function __construct(
        private JWTTokenManagerInterface $jwtTokenManager,
        #[Autowire('%access_token_ttl%')]
        private int $ttlInSeconds,
    ) {
    }

    public function issue(UserDataModel $user): string
    {
        return $this->jwtTokenManager->create(SecurityUser::fromDataModel($user));
    }

    public function getTtlInSeconds(): int
    {
        return $this->ttlInSeconds;
    }
}
