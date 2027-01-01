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
use Discord\Http\Exceptions\NoPermissionsException;
use Discord\Parts\Channel\Channel;
use Discord\Parts\Channel\Thread\Thread;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Guild\Member\Member;
use Discord\Parts\Guild\Role\Role;
use Discord\Parts\User\Client;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The permissions the thread edit helpers ask of the bot before they send a request.
 *
 * @link https://docs.discord.com/developers/topics/threads#editing-deleting-threads
 */
final class ThreadEditPermissionsTest extends DiscordTestCase
{
    private const string GUILD = '10';
    private const string PARENT = '20';
    private const string THREAD = '30';
    private const string BOT = '500';
    private const string OTHER_USER = '42';
    private const MANAGE_THREADS = 1 << 34;
    private const SEND_MESSAGES_IN_THREADS = 1 << 38;
    private const VIEW_CHANNEL = 1 << 10;

    public static function edits(): array
    {
        $send = self::VIEW_CHANNEL | self::SEND_MESSAGES_IN_THREADS;
        $manage = $send | self::MANAGE_THREADS;

        return [
            'rename own thread with only Send Messages in Threads' => ['rename', self::BOT, false, $send, true],
            "rename another user's thread with only Send Messages in Threads" => ['rename', self::OTHER_USER, false, $send, false],
            "rename another user's thread with Manage Threads" => ['rename', self::OTHER_USER, false, $manage, true],
            'rename own thread without Send Messages in Threads' => ['rename', self::BOT, false, self::VIEW_CHANNEL | self::MANAGE_THREADS, false],
            'rename own locked thread without Manage Threads' => ['rename', self::BOT, true, $send, false],
            'rename locked thread with Manage Threads' => ['rename', self::OTHER_USER, true, $manage, true],
            "archive another user's thread with only Send Messages in Threads" => ['archive', self::OTHER_USER, false, $send, false],
            'archive own thread with only Send Messages in Threads' => ['archive', self::BOT, false, $send, true],
            "set auto archive on another user's thread with Manage Threads" => ['setAutoArchiveDuration', self::OTHER_USER, false, $manage, true],
            "unarchive another user's thread with only Send Messages in Threads" => ['unarchive', self::OTHER_USER, false, $send, true],
            'unarchive without Send Messages in Threads' => ['unarchive', self::BOT, false, self::VIEW_CHANNEL, false],
            'unarchive own locked thread without Manage Threads' => ['unarchive', self::BOT, true, $send, false],
            'unarchive locked thread with Manage Threads' => ['unarchive', self::OTHER_USER, true, $manage, true],
        ];
    }

    #[DataProvider('edits')]
    public function testEditingAThreadChecksThePermissionsDiscordRequires(string $method, string $owner, bool $locked, int $permissions, bool $allowed)
    {
        return wait(function (Discord $discord, $resolve) use ($method, $owner, $locked, $permissions, $allowed) {
            [$thread, $driver] = $this->threadWithBot((string) $permissions, $owner, $locked);

            $args = match ($method) {
                'rename' => ['renamed'],
                'setAutoArchiveDuration' => [1440],
                default => [],
            };

            $thread->{$method}(...$args)
                ->then(
                    function () use ($allowed, $driver) {
                        $this->assertTrue($allowed, 'The edit should have been refused.');
                        $this->assertCount(1, $driver->requests);
                        $this->assertSame('PATCH', $driver->requests[0]['method']);
                        $this->assertStringEndsWith('/channels/'.self::THREAD, $driver->requests[0]['url']);
                    },
                    function (\Throwable $e) use ($allowed, $driver) {
                        $this->assertFalse($allowed, 'The edit should have been sent: '.$e->getMessage());
                        $this->assertInstanceOf(NoPermissionsException::class, $e);
                        $this->assertSame([], $driver->requests);
                    },
                )
                ->then($resolve, $resolve);
        });
    }

    /**
     * A thread in a guild where `@everyone` has the given permissions and the bot is a member.
     *
     * @return array{0: Thread, 1: object}
     */
    private function threadWithBot(string $everyonePermissions, string $owner, bool $locked): array
    {
        $mock = getMockDiscord();
        $metadata = fn () => (object) ['archived' => false, 'locked' => $locked, 'auto_archive_duration' => 1440, 'archive_timestamp' => '2026-12-10T00:00:00+00:00'];
        $driver = getMockHttpDriver(fn () => ['id' => self::THREAD, 'name' => 'renamed', 'type' => Channel::TYPE_PUBLIC_THREAD, 'guild_id' => self::GUILD, 'parent_id' => self::PARENT, 'thread_metadata' => $metadata()]);
        $mock->getHttpClient()->setDriver($driver);
        $mock->setClient($mock->getFactory()->part(Client::class, ['id' => self::BOT, 'username' => 'bot'], true));

        /** @var Guild */
        $guild = $mock->getFactory()->part(Guild::class, ['id' => self::GUILD, 'owner_id' => '1'], true);
        $mock->guilds->pushItem($guild);
        $guild->roles->pushItem($mock->getFactory()->part(Role::class, ['id' => self::GUILD, 'guild_id' => self::GUILD, 'permissions' => $everyonePermissions], true));

        /** @var Member */
        $member = $mock->getFactory()->part(Member::class, ['user' => (object) ['id' => self::BOT, 'username' => 'bot'], 'roles' => [], 'guild_id' => self::GUILD], true);
        $guild->members->pushItem($member);

        $parent = $mock->getFactory()->part(Channel::class, ['id' => self::PARENT, 'guild_id' => self::GUILD, 'type' => Channel::TYPE_GUILD_TEXT, 'permission_overwrites' => []], true);
        $guild->channels->pushItem($parent);

        /** @var Thread */
        $thread = $mock->getFactory()->part(Thread::class, [
            'id' => self::THREAD,
            'type' => Channel::TYPE_PUBLIC_THREAD,
            'guild_id' => self::GUILD,
            'parent_id' => self::PARENT,
            'owner_id' => $owner,
            'name' => 'thread',
            'thread_metadata' => $metadata(),
        ], true);

        return [$thread, $driver];
    }
}
