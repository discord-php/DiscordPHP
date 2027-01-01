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

use Discord\Parts\Channel\Channel;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Channel\Thread\Member;
use Discord\Parts\Channel\Thread\Thread;
use Discord\WebSockets\Event;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#thread-member-update
 *
 * @since 7.0.0
 */
class ThreadMemberUpdate extends Event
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
            /** @var Channel */
            foreach ($guild->channels as $channel) {
                /** @var ?Thread */
                if ($thread = yield $channel->threads->cacheGet($data->id)) {
                    $thread->members->set($data->user_id, $memberPart);
                    break;
                }
            }
        }

        return $memberPart;
    }
}
