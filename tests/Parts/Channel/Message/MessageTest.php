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

use Discord\Parts\Channel\Message\Message;
use Discord\Parts\User\User;

final class MessageTest extends DiscordTestCase
{
    /**
     * @covers \Discord\Parts\Channel\Message\Message::getActorAttribute
     */
    public function testActorIsAUser(): void
    {
        $factory = getMockDiscord()->getFactory();

        $message = $factory->part(Message::class, ['id' => '1', 'channel_id' => '2', 'actor' => (object) ['id' => '3', 'username' => 'actor']], true);
        $this->assertInstanceOf(User::class, $message->actor);
        $this->assertSame('3', $message->actor->id);

        $this->assertNull($factory->part(Message::class, ['id' => '1', 'channel_id' => '2'], true)->actor);
    }

    public function testSearchResultFieldsAreKept(): void
    {
        $factory = getMockDiscord()->getFactory();

        $message = $factory->part(Message::class, ['id' => '1', 'channel_id' => '2', 'forward_source_author_id' => '3', 'author_restriction_count' => 1, 'source_author_restriction_count' => 0], true);
        $this->assertSame('3', $message->forward_source_author_id);
        $this->assertSame(1, $message->author_restriction_count);
        $this->assertSame(0, $message->source_author_restriction_count);

        $this->assertNull($factory->part(Message::class, ['id' => '1', 'channel_id' => '2'], true)->forward_source_author_id);
    }
}
