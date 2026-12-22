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

use Discord\Discord;
use Discord\WebSockets\Event;
use Discord\WebSockets\Op;
use Ratchet\Client\WebSocket;
use React\EventLoop\LoopInterface;
use React\EventLoop\TimerInterface;

/**
 * Which session a new gateway connection carries on with, if any.
 */
final class GatewayResumeTest extends DiscordTestCase
{
    /** @var list<array{float, callable}> */
    private array $timers = [];

    /** @var list<int> */
    private array $closes = [];

    /** @var list<array{int, mixed}> */
    private array $sent = [];

    public function testAReconnectResumesTheSession(): void
    {
        $client = $this->client();
        $this->connect($client);
        $this->receive($client, Op::OP_HELLO, (object) ['heartbeat_interval' => 40000]);
        $this->assertSame(Op::OP_IDENTIFY, $this->lastOp(), 'there is nothing to resume yet');
        $this->ready($client, 'first');
        $this->receive($client, Op::OP_DISPATCH, (object) [], 'TEST_EVENT', 42);

        $reconnected = 0;
        $client->on('reconnected', function () use (&$reconnected): void {
            ++$reconnected;
        });

        $this->reconnect($client, 1006);

        $this->assertSame([Op::OP_RESUME, ['token' => 'token', 'session_id' => 'first', 'seq' => 42]], end($this->sent));

        $this->receive($client, Op::OP_DISPATCH, (object) [], Event::RESUMED, 43);
        $this->assertSame(1, $reconnected);
        $this->assertFalse((fn () => $this->reconnecting)->call($client));
    }

    public function testARefusedResumeIdentifiesAndTheNextReconnectResumesTheNewSession(): void
    {
        $client = $this->client();
        $this->connect($client);
        $this->ready($client, 'first');
        $this->reconnect($client, 1006);

        $this->receive($client, Op::OP_INVALID_SESSION, false);
        $this->runTimer(2);
        $this->assertSame(Op::OP_IDENTIFY, $this->lastOp());

        $this->ready($client, 'second');
        $this->reconnect($client, 1006);
        $this->assertSame('second', end($this->sent)[1]['session_id']);
    }

    public function testASessionDiscordEndedIsNotResumed(): void
    {
        foreach ([Op::CLOSE_INVALID_SEQ, Op::CLOSE_SESSION_TIMEOUT] as $code) {
            $client = $this->client();
            $this->connect($client);
            $this->ready($client, 'first');
            $this->reconnect($client, $code);

            $this->assertSame(Op::OP_IDENTIFY, $this->lastOp(), "close code $code");
        }
    }

    public function testAConnectionLostBeforeItsFirstReadyStillStartsTheClient(): void
    {
        $client = $this->client();
        $this->connect($client);
        $this->reconnect($client, 1006);
        $this->assertSame(Op::OP_IDENTIFY, $this->lastOp());

        $this->ready($client, 'first');

        $this->assertSame('1', $client->id, 'the READY after the reconnect is the first, so it sets the client up');
        $this->assertTrue((fn () => $this->emittedInit)->call($client));
    }

    public function testAnInvalidSessionIsForgottenWhenItsConnectionCloses(): void
    {
        $client = $this->client();
        $this->connect($client);
        $this->receive($client, Op::OP_INVALID_SESSION, false);
        $client->handleWsClose(1006, 'gone');
        $this->sent = [];

        $this->runTimer(2);

        $this->assertSame([], $this->sent);
    }

    public function testAMissedHeartbeatAckKeepsTheSession(): void
    {
        $client = $this->client();
        $this->connect($client);
        $this->receive($client, Op::OP_HELLO, (object) ['heartbeat_interval' => 40000]);

        $this->runTimer(40);

        $this->assertCount(1, $this->closes);
        $this->assertNotContains($this->closes[0], [1000, 1001], 'Discord ends the session on these');
    }

    public function testARequestedHeartbeatCarriesTheLastSequenceNumber(): void
    {
        $client = $this->client();
        $this->connect($client);
        $this->receive($client, Op::OP_DISPATCH, (object) [], 'TEST_EVENT', 7);
        (fn () => $this->payloadCount = 119)->call($client);

        $this->receive($client, Op::OP_HEARTBEAT, null);

        $this->assertSame([Op::OP_HEARTBEAT, 7], end($this->sent), 'it does not wait for the payload limit either');
    }

    private function client(): Discord
    {
        $this->timers = $this->closes = $this->sent = [];

        $loop = $this->createStub(LoopInterface::class);
        $loop->method('addPeriodicTimer')->willReturn($this->createStub(TimerInterface::class));
        $loop->method('addTimer')->willReturnCallback(function ($interval, $callback) {
            $this->timers[] = [(float) $interval, $callback];

            return $this->createStub(TimerInterface::class);
        });

        $client = getOfflineDiscord();
        (function () use ($loop) {
            $this->loop = $loop;
            $this->token = 'token';
            $this->options['loadAllMembers'] = false;
        })->call($client);

        return $client;
    }

    private function connect(Discord $client): void
    {
        $socket = $this->createStub(WebSocket::class);
        $socket->method('send')->willReturnCallback(function (string $payload): void {
            $payload = json_decode($payload, true);
            $this->sent[] = [$payload['op'], $payload['d']];
        });
        $socket->method('close')->willReturnCallback(function (int $code): void {
            $this->closes[] = $code;
        });

        $client->handleWsConnection($socket);
    }

    private function reconnect(Discord $client, int $code): void
    {
        $client->handleWsClose($code, 'test close');
        (fn () => $this->reconnecting = true)->call($client);
        $this->connect($client);
        $this->receive($client, Op::OP_HELLO, (object) ['heartbeat_interval' => 40000]);
    }

    private function ready(Discord $client, string $session): void
    {
        $this->receive($client, Op::OP_DISPATCH, (object) [
            'user' => (object) ['id' => '1', 'username' => 'bot'],
            'guilds' => [],
            'session_id' => $session,
            'resume_gateway_url' => 'wss://resume.discord.gg',
            '_trace' => [],
        ], Event::READY, 1);
    }

    private function receive(Discord $client, int $op, $data, ?string $event = null, ?int $seq = null): void
    {
        $payload = json_encode(['op' => $op, 'd' => $data, 's' => $seq, 't' => $event]);
        (fn () => $this->processWsMessage($payload))->call($client);
    }

    private function lastOp(): ?int
    {
        return end($this->sent)[0] ?? null;
    }

    /** Runs the last timer set for this many seconds. */
    private function runTimer(float $interval): void
    {
        foreach (array_reverse($this->timers) as [$seconds, $callback]) {
            if ($seconds === $interval) {
                $callback();

                return;
            }
        }

        $this->fail("No timer of $interval seconds was set.");
    }
}
