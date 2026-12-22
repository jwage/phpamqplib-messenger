<?php

declare(strict_types=1);

namespace Jwage\PhpAmqpLibMessengerBundle\Tests\Unit\Transport\Config;

use InvalidArgumentException;
use Jwage\PhpAmqpLibMessengerBundle\Transport\Config\DelayConfig;
use PhpAmqpLib\Exchange\AMQPExchangeType;
use PHPUnit\Framework\TestCase;
use stdClass;

class DelayConfigTest extends TestCase
{
    public function testDefaultConstruct(): void
    {
        $delayConfig = new DelayConfig();

        self::assertSame('delays', $delayConfig->exchange->name);
        self::assertSame(AMQPExchangeType::DIRECT, $delayConfig->exchange->type);
        self::assertSame('delay_%exchange_name%_%routing_key%_%delay%', $delayConfig->queueNamePattern);
        self::assertFalse($delayConfig->durable);
        self::assertTrue($delayConfig->autoDelete);
        self::assertFalse($delayConfig->native);
    }

    public function testCustomQueueNamePatternIsNotReplacedByTheDefault(): void
    {
        $delayConfig = new DelayConfig(queueNamePattern: 'custom_%delay%');

        self::assertSame('custom_%delay%', $delayConfig->queueNamePattern);
    }

    public function testFromArrayWithEmptyArray(): void
    {
        $delayConfig = DelayConfig::fromArray([]);

        self::assertSame('delays', $delayConfig->exchange->name);
        self::assertSame(AMQPExchangeType::DIRECT, $delayConfig->exchange->type);
        self::assertSame('delay_%exchange_name%_%routing_key%_%delay%', $delayConfig->queueNamePattern);
        self::assertFalse($delayConfig->durable);
        self::assertTrue($delayConfig->autoDelete);
        self::assertFalse($delayConfig->native);
    }

    public function testFromArray(): void
    {
        $delayConfig = DelayConfig::fromArray([
            'exchange' => [
                'name' => 'exchange_name',
                'default_publish_routing_key' => 'routing_key',
                'type' => 'direct',
                'passive' => true,
                'durable' => true,
                'auto_delete' => true,
                'arguments' => ['arg1' => 'val1', 'arg2' => 'val2'],
            ],
            'queue_name_pattern' => 'delay_%exchange_name%_%routing_key%_%delay%',
            'durable' => true,
            'auto_delete' => false,
            'daily_delay_queues' => true,
            'arguments' => ['arg3' => 'val3', 'arg4' => 'val4'],
            'native' => true,
        ]);

        self::assertSame('exchange_name', $delayConfig->exchange->name);
        self::assertSame('routing_key', $delayConfig->exchange->defaultPublishRoutingKey);
        self::assertSame(AMQPExchangeType::DIRECT, $delayConfig->exchange->type);
        self::assertTrue($delayConfig->exchange->passive);
        self::assertTrue($delayConfig->exchange->durable);
        self::assertTrue($delayConfig->exchange->autoDelete);
        self::assertSame(['arg1' => 'val1', 'arg2' => 'val2'], $delayConfig->exchange->arguments);
        self::assertSame('delay_%exchange_name%_%routing_key%_%delay%', $delayConfig->queueNamePattern);
        self::assertTrue($delayConfig->durable);
        self::assertFalse($delayConfig->autoDelete);
        self::assertTrue($delayConfig->dailyDelayQueues);
        self::assertSame(['arg3' => 'val3', 'arg4' => 'val4'], $delayConfig->arguments);
        self::assertTrue($delayConfig->native);
    }

    public function testFromArrayWithInvalidDurableType(): void
    {
        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('Invalid type "object" for key "durable" (expected boolean)');

        DelayConfig::fromArray(['durable' => new stdClass()]);
    }

    public function testFromArrayWithInvalidOptions(): void
    {
        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('Invalid delay option(s) "invalid" passed to the AMQP Messenger transport - known options: "exchange", "enabled", "auto_setup", "queue_name_pattern", "durable", "auto_delete", "daily_delay_queues", "arguments", "native".');

        DelayConfig::fromArray(['invalid' => true]);
    }

    public function testFromArrayWithInvalidTypes(): void
    {
        self::expectException(InvalidArgumentException::class);
        self::expectExceptionMessage('Invalid type "object" for key "enabled" (expected boolean)');

        DelayConfig::fromArray(['enabled' => new stdClass()]);
    }
}
