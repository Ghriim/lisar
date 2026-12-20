<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Arithmetic;

use App\Domain\DTO\Output\Arithmetic\ArithmeticLevelDataOutput;
use App\Fixtures\Arithmetic\ArithmeticFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Arithmetic\GetArithmeticOverviewUseCase;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Alice: 18 right answers at level 1, which opened level 2, and 9 there. */
final class GetArithmeticOverviewUseCaseTest extends KernelTestCase
{
    use ArithmeticTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private GetArithmeticOverviewUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(GetArithmeticOverviewUseCase::class);
        $this->loadFixtures(ArithmeticFixtures::class);
    }

    public function testEachLevelSaysWhetherItIsOpenItsRecordAndWhatItEarns(): void
    {
        $output = $this->useCase->execute($this->alice());

        self::assertSame(
            [[1, true, 18, 2], [2, true, 9, 4], [3, false, null, 7], [4, false, null, 12], [5, false, null, 20]],
            array_map(static fn (ArithmeticLevelDataOutput $level): array => [$level->level, $level->isUnlocked, $level->record, $level->experiencePerRightAnswer], $output->levels),
        );
        self::assertSame([15, 60, 0, 1000], [$output->unlockThreshold, $output->sessionSeconds, $output->experienceToday, $output->experienceCeiling]);
    }

    public function testSomeoneWhoNeverPlayedHasLevelOneOpenOnly(): void
    {
        self::assertSame(
            [true, false, false, false, false],
            array_map(static fn (ArithmeticLevelDataOutput $level): bool => $level->isUnlocked, $this->useCase->execute($this->admin())->levels),
        );
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser));
    }
}
