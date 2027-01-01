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

namespace Discord\Parts\WebSockets;

use Discord\Parts\Part;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Guild\Member\Member;
use Discord\Parts\User\User;

/**
 * Sent on the message object when the message is a response to an Interaction
 * without an existing message.
 *
 * @link https://docs.discord.com/developers/interactions/receiving-and-responding#message-interaction-object
 *
 * @since 7.1.0
 *
 * @property string      $id     ID of the interaction.
 * @property int         $type   Type of interaction.
 * @property string      $name   Name of the application command, including subcommands and subcommand groups.
 * @property User        $user   User who invoked the interaction.
 * @property Member|null $member Partial Member who invoked the interaction.
 *
 * @property      string|null $guild_id
 * @property-read Guild|null  $guild    The guild the interaction was invoked in, if cached.
 */
class MessageInteraction extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'id',
        'type',
        'name',
        'user',
        'member',

        // @internal
        'guild_id',
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $hidden = ['guild_id'];

    /**
     * Returns the interaction's guild from cache, if available.
     *
     * @since 10.68.0
     */
    protected function getGuildAttribute(): ?Guild
    {
        $guildId = $this->attributes['guild_id'] ?? null;

        return $guildId === null ? null : $this->discord->guilds->get('id', $guildId);
    }

    /**
     * Returns the user who invoked the interaction.
     *
     * @return User
     */
    protected function getUserAttribute(): User
    {
        if ($user = $this->discord->users->get('id', $this->attributes['user']->id)) {
            return $user;
        }

        return $this->attributePartHelper('user', User::class);
    }

    /**
     * Returns the partial Member who invoked the interaction.
     *
     * @return Member|null
     */
    protected function getMemberAttribute(): ?Member
    {
        if (isset($this->guild_id)) {
            if ($guild = $this->discord->guilds->get('id', $this->guild_id)) {
                if ($member = $guild->members->get('id', $this->attributes['member']->id ?? $this->user->id)) {
                    return $member;
                }
            }

            return $this->attributePartHelper('member', Member::class, ['guild_id' => $this->guild_id]);
        }

        return null;
    }
}
