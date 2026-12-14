<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Contract;

/**
 * Mints refresh tokens and reduces them to what we are willing to store. Drawing randomness and
 * hashing are an infrastructure concern and live there; this is the seam that keeps them out of
 * the use cases.
 *
 * Only the hash is persisted: a dump of the session table must not let anyone resume a session.
 */
interface RefreshTokenGeneratorContractGateway
{
    public function generate(): string;

    public function hash(string $token): string;
}
