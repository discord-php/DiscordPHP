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

namespace Discord\WebSockets\Events\Data;

use Discord\Parts\Channel\Channel;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Part;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#invite-delete-invite-delete-event-fields
 *
 * @since 10.46.0
 *
 * @property string|null $channel_id Channel of the invite.
 * @property string|null $guild_id   Guild of the invite.
 * @property string      $code       Unique invite code.
 *
 * @property Guild|null   $guild      Guild of the invite.
 * @property Channel|null $channel    Channel of the invite.
 * @property string       $invite_url The URL to the invite.
 */
class InviteDeleteData extends Part
{
    #[\Override]
    protected $fillable = [
        'channel_id',
        'guild_id',
        'code',
    ];

    /**
     * Gets the guild attribute.
     *
     * @return ?Guild
     */
    protected function getGuildAttribute(): ?Guild
    {
        if ($this->guild_id === null) {
            return null;
        }

        return $this->discord->guilds->get('id', $this->guild_id);
    }

    /**
     * Gets the channel attribute.
     *
     * @return ?Channel
     */
    protected function getChannelAttribute(): ?Channel
    {
        if ($this->channel_id === null) {
            return null;
        }

        return $this->discord->getChannel($this->channel_id);
    }

    /**
     * Returns the invite URL attribute.
     *
     * @return string The URL to the invite.
     */
    protected function getInviteUrlAttribute(): string
    {
        return 'https://discord.gg/'.$this->code;
    }
}
