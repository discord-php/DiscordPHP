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

namespace Discord\WebSockets\Events;

use Discord\Parts\Guild\Member\Member;
use Discord\WebSockets\Event;
use Discord\Parts\Guild\Guild;

/**
 * Sent when a user joins a guild. This event can be sent when the user is already a member of the guild.
 *
 * The inner payload is a guild member object with an extra `guild_id` key.
 *
 * @link https://docs.discord.com/developers/events/gateway-events#guild-member-add
 *
 * @since 2.1.3
 */
class GuildMemberAdd extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        /** @var Member */
        $memberPart = $this->factory->part(Member::class, (array) $data, true);

        /** @var ?Guild */
        if ($guild = yield $this->discord->guilds->cacheGet($data->guild_id)) {
            $guild->members->set($data->user->id, $memberPart);
            ++$guild->member_count;
        }

        $this->cacheUser($data->user);

        return $memberPart;
    }
}
