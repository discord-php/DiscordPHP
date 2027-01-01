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

namespace Discord\Parts\Guild\NewMemberWelcome;

use Discord\Parts\Channel\Channel;
use Discord\Parts\Part;
use Discord\Parts\Guild\Emoji;
use Discord\Parts\Guild\Guild;

/**
 * Resource channel in a server guide.
 *
 * @link https://github.com/discord/discord-api-spec/blob/7cba79e03a393456fc904cff470097d3be383bec/specs/openapi_preview.json#L34147
 *
 * @since 10.47.0
 *
 * @property string      $channel_id  The ID of the channel that provides resources for new members.
 * @property string      $title       The title of the resource channel (max 60 characters).
 * @property string      $description The description of the resource channel (max 200 characters).
 * @property Emoji|null  $emoji       The partial emoji representing the resource channel.
 * @property string|null $icon        The icon hash representing the resource channel.
 *
 * @property-read string|null  $guild_id The guild id associated with this resource channel.
 * @property-read Guild|null   $guild    The guild associated with this resource channel.
 * @property-read Channel|null $channel  The channel associated with this resource channel.
 */
class ResourceChannel extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'channel_id',
        'title',
        'description',
        'emoji',
        'icon',

        // @internal
        'guild_id',
    ];

    /**
     * Gets the emoji.
     *
     * @return Emoji|null
     */
    protected function getEmojiAttribute(): ?Emoji
    {
        return $this->attributePartHelper('emoji', Emoji::class);
    }

    /**
     * Gets the guild.
     *
     * @return Guild|null
     */
    protected function getGuildAttribute(): ?Guild
    {
        return $this->discord->guilds->get('id', $this->guild_id);
    }

    /**
     * Gets the channel.
     *
     * @return Channel|null
     */
    protected function getChannelAttribute(): ?Channel
    {
        return $this->discord->channels->get('id', $this->channel_id);
    }
}
