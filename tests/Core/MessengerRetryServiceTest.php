<?php
declare(strict_types=1);

namespace PcComponentes\MessengerRetryBundle\Tests\Core;

use PcComponentes\Ddd\Application\Command;
use PcComponentes\MessengerRetryBundle\Core\MessengerRetryService;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;

final class MessengerRetryServiceTest extends TestCase
{
    private MessengerRetryService $service;

    protected function setUp(): void
    {
        $this->service = MessengerRetryServiceGenerator::execute([
            MessengerRetryConfigurationGenerator::execute(msgTypes: [Command::class => true]),
        ]);
    }

    #[Test]
    public function given_an_unconfigured_message_when_checked_for_retryable_then_returns_false(): void
    {
        self::assertFalse($this->service->isRetryable(new Envelope(new \stdClass())));
    }

    #[Test]
    public function given_a_configured_message_when_checked_for_retryable_then_uses_its_policy(): void
    {
        self::assertTrue($this->service->isRetryable(new Envelope($this->createStub(Command::class))));
    }

    #[Test]
    public function given_an_unconfigured_message_when_getting_waiting_time_then_returns_zero(): void
    {
        self::assertSame(0, $this->service->getWaitingTime(new Envelope(new \stdClass())));
    }

    #[Test]
    public function given_a_configured_message_when_getting_waiting_time_then_uses_its_policy(): void
    {
        $envelope = new Envelope($this->createStub(Command::class), [RedeliveryStampGenerator::execute(1)]);
        self::assertSame(60000, $this->service->getWaitingTime($envelope));
    }
}
