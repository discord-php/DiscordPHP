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
use Discord\Parts\Channel\Channel;
use Discord\Parts\Invite\Invite;
use Discord\Parts\Guild\Guild;
use Discord\WebSockets\Events\Data\InviteDeleteData;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#invite-delete-invite-delete-event-fields
 *
 * @since 5.0.0
 */
class InviteDelete extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        $invitePart = null;

        $data = $this->factory->part(InviteDeleteData::class, (array) $data, true);

        /** @var ?Guild */
        if ($guild = yield $this->discord->guilds->cacheGet($data->guild_id)) {
            /** @var ?Channel */
            if ($channel = yield $guild->channels->cacheGet($data->channel_id)) {
                /** @var ?Invite */
                $invitePart = yield $channel->invites->cachePull($data->code);
            }

            // InviteCreate caches it in both
            /** @var ?Invite */
            $guildInvitePart = yield $guild->invites->cachePull($data->code);
            $invitePart ??= $guildInvitePart;
        }

        return $invitePart ?? $data;
    }
}
