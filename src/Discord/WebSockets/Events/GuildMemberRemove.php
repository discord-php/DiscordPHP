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
 * @link https://docs.discord.com/developers/events/gateway-events#guild-member-remove
 *
 * @since 2.1.3
 */
class GuildMemberRemove extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        $memberPart = null;

        /** @var ?Guild */
        if ($guild = yield $this->discord->guilds->cacheGet($data->guild_id)) {
            /** @var ?Member */
            $memberPart = yield $guild->members->cachePull($data->user->id);
            --$guild->member_count;
        }

        if ($memberPart) {
            $memberPart->markDeleted();
        } else {
            /** @var Member */
            $memberPart = $this->factory->part(Member::class, (array) $data);
        }

        $this->cacheUser($data->user);

        return $memberPart;
    }
}
