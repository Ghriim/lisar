<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\Gateway\Contract\RefreshTokenGeneratorContractGateway;

/**
 * 32 random bytes in hexadecimal, reduced to their SHA-256 for storage, behind the Domain's own
 * contract.
 */
final readonly class RefreshTokenGenerator implements RefreshTokenGeneratorContractGateway
{
    private const int BYTES = 32;

    public function generate(): string
    {
        return bin2hex(random_bytes(self::BYTES));
    }

    public function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
