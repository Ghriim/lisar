<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Arithmetic;

use App\Domain\DTO\Input\Arithmetic\ListArithmeticSessionsDataInput;
use App\Domain\DTO\Output\Arithmetic\ArithmeticSessionDataOutput;
use App\Fixtures\Arithmetic\ArithmeticFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Arithmetic\ListArithmeticSessionsUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Alice played level 1, then level 2; the admin never played. */
final class ListArithmeticSessionsUseCaseTest extends KernelTestCase
{
    use ArithmeticTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private ListArithmeticSessionsUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(ListArithmeticSessionsUseCase::class);
        $this->loadFixtures(ArithmeticFixtures::class);
    }

    public function testItListsTheCallersSessionsLatestFirst(): void
    {
        $page = $this->useCase->execute($this->alice());

        self::assertSame(2, $page->total);
        self::assertSame(
            [[2, 9, 11, null, null], [1, 18, 20, null, null]],
            array_map(static fn (ArithmeticSessionDataOutput $session): array => [$session->level, $session->rightAnswerCount, $session->answerCount, $session->correction, $session->question], $page->items),
        );
    }

    public function testSomeoneElsesSessionsAreNotListed(): void
    {
        self::assertSame(0, $this->useCase->execute($this->admin())->total);
    }

    public function testItPages(): void
    {
        $page = $this->useCase->execute($this->alice(), new ListArithmeticSessionsDataInput(page: 2, perPage: 1));

        self::assertSame([2, 2, [1]], [$page->total, $page->page, array_map(static fn (ArithmeticSessionDataOutput $session): int => $session->level, $page->items)]);
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser));
    }
}
