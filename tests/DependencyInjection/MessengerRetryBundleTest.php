<?php
declare(strict_types=1);

namespace PcComponentes\MessengerRetryBundle\Tests\DependencyInjection;

use PcComponentes\Ddd\Application\Command;
use PcComponentes\MessengerRetryBundle\Core\MessengerRetryService;
use PcComponentes\MessengerRetryBundle\MessengerRetryBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Messenger\Envelope;

final class MessengerRetryBundleTest extends TestCase
{
    public function testBuildsTheRetryStrategyFromBundleConfiguration(): void
    {
        $container = new ContainerBuilder();
        $bundle = new MessengerRetryBundle();
        $extension = $bundle->getContainerExtension();
        $extension->load([[
            [
                'max_retries' => 0,
                'delay_milliseconds' => 2000,
                'msg_types' => [[Command::class => 'always_retry']],
            ],
        ]], $container);
        $bundle->build($container);
        $container->setAlias('test.retry_strategy', MessengerRetryService::class)->setPublic(true);
        $container->compile();

        $service = $container->get('test.retry_strategy');
        $envelope = new Envelope($this->createStub(Command::class));

        self::assertTrue($service->isRetryable($envelope));
        self::assertSame(2000, $service->getWaitingTime($envelope));
    }
}
