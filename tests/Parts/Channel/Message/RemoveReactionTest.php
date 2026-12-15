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
use Discord\Parts\Channel\Message\Message;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The reaction routes DiscordPHP builds, answered by a mock driver instead of Discord.
 */
final class RemoveReactionTest extends DiscordTestCase
{
    public static function reactionRequests(): iterable
    {
        yield 'react' => [fn (Message $m) => $m->react('🤪'), 'PUT', '/channels/2/messages/1/reactions/%F0%9F%A4%AA/@me'];
        yield 'delete all' => [fn (Message $m) => $m->deleteAllReactions(), 'DELETE', '/channels/2/messages/1/reactions'];
        yield 'delete own' => [fn (Message $m) => $m->deleteOwnReaction('🤪'), 'DELETE', '/channels/2/messages/1/reactions/%F0%9F%A4%AA/@me'];
        yield 'delete user' => [fn (Message $m) => $m->deleteUserReaction('🤪', '99'), 'DELETE', '/channels/2/messages/1/reactions/%F0%9F%A4%AA/99'];
        yield 'delete emoji' => [fn (Message $m) => $m->deleteEmojiReactions('🤪'), 'DELETE', '/channels/2/messages/1/reactions/%F0%9F%A4%AA'];
    }

    #[DataProvider('reactionRequests')]
    public function testReactionRequestTargetsTheDocumentedRoute(callable $call, string $method, string $path)
    {
        return wait(function (Discord $discord, $resolve) use ($call, $method, $path) {
            $mock = getMockDiscord();
            $driver = getMockHttpDriver(fn () => null);
            $mock->getHttpClient()->setDriver($driver);
            $message = $mock->getFactory()->part(Message::class, ['id' => '1', 'channel_id' => '2'], true);

            $call($message)
                ->then(function () use ($driver, $method, $path) {
                    $this->assertCount(1, $driver->requests);
                    $this->assertSame($method, $driver->requests[0]['method']);
                    $this->assertStringEndsWith($path, $driver->requests[0]['url']);
                })
                ->then($resolve, $resolve);
        });
    }

    public function testDeletingAReactionWithoutAnEmojiIsRefusedBeforeAnyRequest()
    {
        return wait(function (Discord $discord, $resolve) {
            $mock = getMockDiscord();
            $driver = getMockHttpDriver(fn () => null);
            $mock->getHttpClient()->setDriver($driver);
            $message = $mock->getFactory()->part(Message::class, ['id' => '1', 'channel_id' => '2'], true);

            $message->deleteEmojiReactions(null)
                ->then(
                    fn () => $this->fail('An emoji is required.'),
                    function (\Throwable $e) use ($driver) {
                        $this->assertInstanceOf(\DomainException::class, $e);
                        $this->assertSame([], $driver->requests);
                    },
                )
                ->then($resolve, $resolve);
        });
    }
}
