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

use Discord\WebSockets\Event;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Guild\ScheduledEvent\ScheduledEvent;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#guild-scheduled-event-delete
 *
 * @since 7.0.0
 */
class GuildScheduledEventDelete extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        $scheduledEventPart = null;

        /** @var ?Guild */
        if ($guild = yield $this->discord->guilds->cacheGet($data->guild_id)) {
            /** @var ?ScheduledEvent */
            if ($scheduledEventPart = yield $guild->guild_scheduled_events->cachePull($data->id)) {
                $scheduledEventPart->fill((array) $data);
                $scheduledEventPart->markDeleted();
            }
        }

        if (isset($data->creator)) {
            $this->cacheUser($data->creator);
        }

        return $scheduledEventPart ?? $this->factory->part(ScheduledEvent::class, (array) $data);
    }
}
