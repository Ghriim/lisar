<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\HttpKernel\EventListener;

use App\Domain\DTO\DataModel\User\UserDataModel;
use App\Fixtures\Gamification\ExperienceGainFixtures;
use App\Fixtures\User\UserFixtures;
use App\Infrastructure\HttpKernel\EventListener\XpGainListener;
use App\Infrastructure\Security\SecurityUser;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

use function json_decode;

use const JSON_THROW_ON_ERROR;

/** Alice has earned 520 XP in all: level 3, 270 into it, 450 to go from level 3 to level 4. */
final class XpGainListenerTest extends KernelTestCase
{
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadFixtures(ExperienceGainFixtures::class);
    }

    public function testAWriteOfThePersonsAnswersWithTheirExperience(): void
    {
        $this->signIn(UserFixtures::ALICE);

        $response = $this->respond(Request::METHOD_POST, '/api/me/tasks/1/complete');

        self::assertSame(
            ['level' => 3, 'experience' => 520, 'experienceIntoLevel' => 270, 'experienceForNextLevel' => 450],
            json_decode((string) $response->headers->get(XpGainListener::HEADER), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function testAReadSaysNothing(): void
    {
        $this->signIn(UserFixtures::ALICE);

        self::assertFalse($this->respond(Request::METHOD_GET, '/api/me/tasks')->headers->has(XpGainListener::HEADER));
    }

    /** Signing in, signing up, the back-office: none of it is the person's own data. */
    public function testAWriteOutsideThePersonsDataSaysNothing(): void
    {
        $this->signIn(UserFixtures::ALICE);

        self::assertFalse($this->respond(Request::METHOD_POST, '/api/auth/refresh')->headers->has(XpGainListener::HEADER));
    }

    public function testARefusedWriteSaysNothing(): void
    {
        $this->signIn(UserFixtures::ALICE);

        self::assertFalse($this->respond(Request::METHOD_POST, '/api/me/tasks', Response::HTTP_UNPROCESSABLE_ENTITY)->headers->has(XpGainListener::HEADER));
    }

    public function testWithoutAnyoneSignedInItSaysNothing(): void
    {
        self::assertFalse($this->respond(Request::METHOD_POST, '/api/me/tasks')->headers->has(XpGainListener::HEADER));
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $this->signIn(UserFixtures::ALICE);

        $this->assertQueryCountAtMost(
            fn () => null,
            fn () => $this->respond(Request::METHOD_POST, '/api/me/tasks/1/complete'),
            // The status' sums, in one query.
            max: 1,
        );
    }

    private function signIn(string $reference): void
    {
        $user = $this->currentUser($this->getReference($reference, UserDataModel::class)->id ?? 0);
        $securityUser = SecurityUser::fromDataModel($user);
        self::getContainer()->get(TokenStorageInterface::class)->setToken(new UsernamePasswordToken($securityUser, 'api', $securityUser->getRoles()));
    }

    private function respond(string $method, string $path, int $status = Response::HTTP_OK): Response
    {
        $response = new Response('', $status);
        $event = new ResponseEvent(self::$kernel ?? self::bootKernel(), Request::create($path, $method), HttpKernelInterface::MAIN_REQUEST, $response);

        self::getContainer()->get(XpGainListener::class)->__invoke($event);

        return $response;
    }
}
