<?php

declare(strict_types=1);

namespace App\Infrastructure\HttpKernel\EventListener;

use App\Infrastructure\Security\SecurityUser;
use App\UseCase\Gamification\GetStatusUseCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

use function in_array;
use function json_encode;
use function str_starts_with;

use const JSON_THROW_ON_ERROR;

/**
 * What the person's experience stands at, on the answer of each of their writes: any write may
 * have earned or taken some back — a task done, a habit ticked, a tracker keeping a habit — so the
 * front end compares it with what it shows, and refreshes the experience and the levels it draws,
 * announcing a level gained. The one place where the experience joins a response.
 */
#[AsEventListener]
final readonly class XpGainListener
{
    public const string HEADER = 'X-Experience';

    private const array READS = [Request::METHOD_GET, Request::METHOD_HEAD, Request::METHOD_OPTIONS];

    public function __construct(
        private Security $security,
        private GetStatusUseCase $getStatusUseCase,
    ) {
    }

    public function __invoke(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();

        if (false === $event->isMainRequest()
            || true === in_array($request->getMethod(), self::READS, true)
            || false === str_starts_with($request->getPathInfo(), '/api/me/')
            || false === $response->isSuccessful()) {
            return;
        }

        $user = $this->security->getUser();
        if (false === $user instanceof SecurityUser) {
            return;
        }

        $progress = $this->getStatusUseCase->execute($user->user)->progress;
        $response->headers->set(self::HEADER, json_encode([
            'level' => $progress->level,
            'experience' => $progress->experience,
            'experienceIntoLevel' => $progress->experienceIntoLevel,
            'experienceForNextLevel' => $progress->experienceForNextLevel,
        ], JSON_THROW_ON_ERROR));
    }
}
