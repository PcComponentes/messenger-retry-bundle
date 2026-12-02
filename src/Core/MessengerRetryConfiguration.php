<?php
declare(strict_types=1);

namespace PcComponentes\MessengerRetryBundle\Core;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Retry\MultiplierRetryStrategy;
use Symfony\Component\Messenger\Retry\RetryStrategyInterface;
use Symfony\Component\Messenger\Stamp\RedeliveryStamp;

final class MessengerRetryConfiguration implements RetryStrategyInterface
{
    private MultiplierRetryStrategy $strategy;

    /** @param array<class-string, bool|null> $msgTypes */
    public function __construct(
        int $maxRetries,
        private int $delayMilliseconds,
        private float $multiplier,
        private int $maxDelayMilliseconds,
        private array $msgTypes,
    ) {
        $this->strategy = new MultiplierRetryStrategy(
            $maxRetries,
            $delayMilliseconds,
            $multiplier,
            $maxDelayMilliseconds,
        );
    }

    public function isRetryable(Envelope $message, ?\Throwable $throwable = null): bool
    {
        $action = $this->getActionMessage(
            $message->getMessage(),
        );

        if (\is_bool($action)) {
            return $action;
        }

        return $this->strategy->isRetryable($message, $throwable);
    }

    public function getWaitingTime(Envelope $message, ?\Throwable $throwable = null): int
    {
        $retries = RedeliveryStamp::getRetryCountFromEnvelope($message);
        $delay = $this->delayMilliseconds * $this->multiplier ** $retries;

        if ($delay > $this->maxDelayMilliseconds && 0 !== $this->maxDelayMilliseconds) {
            return $this->maxDelayMilliseconds;
        }

        return (int) \ceil($delay);
    }

    public function isValidMessage(Envelope $message): bool
    {
        foreach (\array_keys($this->msgTypes) as $msgType) {
            if ($message->getMessage() instanceof $msgType) {
                return true;
            }
        }

        return false;
    }

    private function getActionMessage(object $message): ?bool
    {
        foreach ($this->msgTypes as $msgType => $action) {
            if ($message instanceof $msgType) {
                return $action;
            }
        }

        return null;
    }
}
