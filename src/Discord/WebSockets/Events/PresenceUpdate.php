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

use Discord\Parts\WebSockets\PresenceUpdate as PresenceUpdatePart;
use Discord\WebSockets\Event;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Guild\Member\Member;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#presence-update
 *
 * @see \Discord\Parts\WebSockets\PresenceUpdate
 *
 * @since 2.1.3
 */
class PresenceUpdate extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        /** @var PresenceUpdatePart */
        $presence = $this->factory->part(PresenceUpdatePart::class, (array) $data, true);

        /** @var ?Guild */
        if ($guild = yield $this->discord->guilds->cacheGet($data->guild_id)) {
            /** @var ?Member */
            if ($member = yield $guild->members->cacheGet($data->user->id)) {
                $oldPresence = $member->updateFromPresence($presence);

                $guild->members->set($data->user->id, $member);

                return [$presence, $oldPresence];
            }
        }

        return $presence;
    }
}
