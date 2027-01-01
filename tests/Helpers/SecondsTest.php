<?php

declare(strict_types=1);

/*
 * This file is a part of the DiscordPHP project.
 *
 * Copyright (c) 2015-2022 David Cole <david.cole1340@gmail.com>
 * Copyright (c) 2020-present Valithor Obsidion <valithor@discordphp.org>
 *
 * This file is subject to the MIT license that is bundled
 * with this source code in the LICENSE.md file.
 */

use Discord\Builders\Components\Button;
use Discord\Discord;
use Discord\Helpers\Seconds;
use Discord\RPC\IpcOptions;
use Discord\RPC\WindowsPipeConnector;
use React\EventLoop\LoopInterface;
use React\EventLoop\TimerInterface;
use Time\Duration;

final class SecondsTest extends DiscordTestCase
{
    public function testNumbersPassThroughAsFloatSeconds(): void
    {
        $this->assertSame(5.0, Seconds::from(5));
        $this->assertSame(2.5, Seconds::from(2.5));
        $this->assertNull(Seconds::fromNullable(null));
    }

    public function testDurationsBecomeFloatSeconds(): void
    {
        $this->assertSame(1.5, Seconds::from(Duration::fromMilliseconds(1500)));
        $this->assertSame(900.0, Seconds::from(Duration::fromMinutes(15)));
        $this->assertSame(-0.25, Seconds::from(Duration::fromMilliseconds(250)->negate()));
        $this->assertSame(0.001, Seconds::fromNullable(Duration::fromMicroseconds(1000)));
    }

    public function testIpcOptionsAcceptDurationConnectTimeout(): void
    {
        $values = new IpcOptions(['connect_timeout' => Duration::fromMilliseconds(2500)])->values();

        $this->assertSame(2.5, $values['connect_timeout']);
    }

    public function testWindowsPipeConnectorAcceptsDuration(): void
    {
        $loop = $this->createStub(LoopInterface::class);

        $this->assertInstanceOf(WindowsPipeConnector::class, new WindowsPipeConnector('/trusted/node', $loop, Duration::fromSeconds(3)));

        $this->expectException(\InvalidArgumentException::class);
        new WindowsPipeConnector('/trusted/node', $loop, Duration::fromMinutes(6));
    }

    public function testComponentListenerTimeoutAcceptsDuration(): void
    {
        $seen = null;
        $loop = $this->createMock(LoopInterface::class);
        $loop->expects($this->once())
            ->method('addTimer')
            ->willReturnCallback(function ($interval) use (&$seen) {
                $seen = $interval;

                return $this->createStub(TimerInterface::class);
            });

        $discord = $this->getMockBuilder(Discord::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getLoop', 'on', 'removeListener'])
            ->getMock();
        $discord->method('getLoop')->willReturn($loop);

        Button::new(Button::STYLE_PRIMARY)->setListener(static fn () => null, $discord, false, Duration::fromSeconds(90));

        $this->assertSame(90.0, $seen);
    }
}
