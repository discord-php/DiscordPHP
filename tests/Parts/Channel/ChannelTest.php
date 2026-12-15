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

use Discord\Parts\Channel\Channel;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @covers \Discord\Parts\Channel\Channel
 */
final class ChannelTest extends DiscordTestCase
{
    public static function channelKinds(): iterable
    {
        yield 'text' => [Channel::TYPE_GUILD_TEXT, true, false];
        yield 'voice' => [Channel::TYPE_GUILD_VOICE, true, true];
        yield 'stage' => [Channel::TYPE_GUILD_STAGE_VOICE, true, true];
        yield 'category' => [Channel::TYPE_GUILD_CATEGORY, false, false];
        yield 'forum' => [Channel::TYPE_GUILD_FORUM, false, false];
    }

    #[DataProvider('channelKinds')]
    public function testChannelKindFollowsItsType(int $type, bool $text, bool $voice): void
    {
        $channel = getMockDiscord()->getFactory()->part(Channel::class, ['id' => '1', 'guild_id' => '2', 'type' => $type], true);

        $this->assertSame($text, $channel->isTextBased());
        $this->assertSame($voice, $channel->isVoiceBased());
    }

    public function testChannelPayloadReplacesPermissionOverwrites(): void
    {
        $mock = getMockDiscord();
        $channel = $mock->getFactory()->part(Channel::class, [
            'id' => '10',
            'guild_id' => '10',
            'type' => Channel::TYPE_GUILD_TEXT,
            'permission_overwrites' => [
                ['id' => '10', 'type' => 0, 'allow' => '0', 'deny' => '1024'],
                ['id' => '20', 'type' => 0, 'allow' => '1024', 'deny' => '0'],
            ],
        ], true);

        $retainedOverwrite = $channel->overwrites->offsetGet('10');
        $channel->fill([
            'permission_overwrites' => [
                ['id' => '10', 'type' => 0, 'allow' => '2048', 'deny' => '1024'],
            ],
        ]);

        $this->assertCount(1, $channel->overwrites);
        $this->assertSame($retainedOverwrite, $channel->overwrites->offsetGet('10'));
        $this->assertNull($channel->overwrites->offsetGet('20'));
        $this->assertSame(['10'], array_column($channel->permission_overwrites, 'id'));
    }

    public function testChannelObfuscatedFlagMatchesDiscord(): void
    {
        $this->assertSame(1 << 17, Channel::FLAG_CHANNEL_OBFUSCATED);
    }
}
