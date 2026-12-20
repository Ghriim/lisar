<?php

declare(strict_types=1);

namespace App\Tests\Integration\UseCase\Arithmetic;

use App\Domain\DTO\Input\Arithmetic\CreateArithmeticSessionDataInput;
use App\Domain\Exception\ValidationException;
use App\Domain\Validation\Constraint\Arithmetic\ArithmeticLevelUnlockedConstraint;
use App\Domain\Validation\Validator\Arithmetic\CreateArithmeticSessionValidator;
use App\Fixtures\Arithmetic\ArithmeticFixtures;
use App\Tests\Integration\LoadFixturesTrait;
use App\Tests\Integration\QueryCountTrait;
use App\Tests\Integration\SignedInUserTrait;
use App\UseCase\Arithmetic\CreateArithmeticSessionUseCase;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Alice opened level 2 with 18 right answers at level 1; level 3 is still locked. */
final class CreateArithmeticSessionUseCaseTest extends KernelTestCase
{
    use ArithmeticTestTrait;
    use LoadFixturesTrait;
    use QueryCountTrait;
    use SignedInUserTrait;

    private CreateArithmeticSessionUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useCase = self::getContainer()->get(CreateArithmeticSessionUseCase::class);
        $this->loadFixtures(ArithmeticFixtures::class);
    }

    /** Started now, 60 seconds long, with a first calculation whose result is kept back. */
    public function testItStartsASessionWithItsFirstCalculation(): void
    {
        $before = new DateTimeImmutable('-1 second');

        $output = $this->useCase->execute($this->alice(), new CreateArithmeticSessionDataInput(2));

        self::assertSame([2, 0, 0, 0], [$output->level, $output->rightAnswerCount, $output->answerCount, $output->experience]);
        self::assertGreaterThanOrEqual($before, new DateTimeImmutable($output->startedAt));
        self::assertEquals((new DateTimeImmutable($output->startedAt))->modify('+60 seconds'), new DateTimeImmutable($output->endsAt));
        self::assertNull($output->correction);
        self::assertNotNull($output->question);
        self::assertNull($output->question->answer);
        self::assertSame($output->id, $this->rereadQuestion($output->question->id)->session->id);
    }

    /** Level 1 is open to anyone, never played or not. */
    public function testLevelOneIsOpenToSomeoneWhoNeverPlayed(): void
    {
        self::assertSame(1, $this->useCase->execute($this->admin(), new CreateArithmeticSessionDataInput(1))->level);
    }

    public function testItRefusesALevelNotOpenYet(): void
    {
        $this->assertRefused(['level' => [ArithmeticLevelUnlockedConstraint::LEVEL_LOCKED]], fn () => $this->useCase->execute($this->alice(), new CreateArithmeticSessionDataInput(3)));
        $this->assertRefused(['level' => [ArithmeticLevelUnlockedConstraint::LEVEL_LOCKED]], fn () => $this->useCase->execute($this->admin(), new CreateArithmeticSessionDataInput(2)));
    }

    public function testItStaysWithinItsQueryBudget(): void
    {
        $this->assertQueryCountAtMost(fn () => $this->alice(), fn ($currentUser) => $this->useCase->execute($currentUser, new CreateArithmeticSessionDataInput(2)));
    }

    /** @param array<string, list<string>> $violations */
    private function assertRefused(array $violations, callable $execute): void
    {
        try {
            $execute();
            self::fail('Expected ValidationException');
        } catch (ValidationException $exception) {
            self::assertSame(CreateArithmeticSessionValidator::ERROR_CODE, $exception->errorCode);
            self::assertSame($violations, $exception->violations);
        }
    }
}
