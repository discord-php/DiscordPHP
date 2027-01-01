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

use Discord\Helpers\ExCollectionInterface;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Guild\Role\Role;
use Discord\Parts\Part;
use Discord\Parts\Guild\Member\Member;
use Discord\Parts\User\Activity;
use Discord\Parts\User\User;
use Discord\Parts\User\ClientStatus;

/**
 * A PresenceUpdate part is used when the `PRESENCE_UPDATE` event is fired on
 * the WebSocket. It contains information about the users presence such as their
 * status (online/away) and their current game.
 *
 * If the presence author's Profile Privacy Setting is set to `Friends Only`, or to `Friends & Small Servers Only` in a guild with more than 200 members,
 * their custom status (activity type `4`) is omitted from `activities` in Presence Update events dispatched to that guild.
 * This applies to any subscription to the guild's presence, including bots and apps.
 * Other activity types are not affected by this setting.
 * @see https://support.discord.com/hc/en-us/articles/38859942749463-Profile-Privacy-Setting-on-Discord
 *
 * @since 2.1.3
 *
 * @link https://docs.discord.com/developers/events/gateway-events#presence
 *
 * @property      User                                       $user            The user that the presence update affects.
 * @property      string                                     $guild_id        The unique identifier of the guild that the presence update affects.
 * @property-read Guild|null                                 $guild           The guild that the presence update affects.
 * @property      string                                     $status          The updated status of the user.
 * @property      ExCollectionInterface<Activity>|Activity[] $activities      The activities of the user.
 * @property-read Activity                                   $game            The updated game of the user.
 * @property      ClientStatus                               $client_status   Status of the client.
 * @property      string|null                                $desktop_status  Status of the user on their desktop client. Null if they are not active on desktop.
 * @property      string|null                                $mobile_status   Status of the user on their mobile client. Null if they are not active on mobile.
 * @property      string|null                                $web_status      Status of the user on their web client. Null if they are not active on web.
 * @property      string|null                                $vr_status       Status of the user on their VR client. Null if they are not active on VR.
 * @property      string|null                                $embedded_status Status of the user on an embedded application (Xbox, PlayStation, in-game). Null if they are not active on an embedded application.
 *
 * @property-read string                             $id     The ID of the user.
 * @property-read Member                             $member The member that the presence update affects.
 * @property-read ExCollectionInterface<Role>|Role[] $roles  Roles that the user has in the guild.
 *
 * @phpstan-property      ExCollectionInterface<Activity> $activities
 * @phpstan-property-read ExCollectionInterface<Role>     $roles
 */
class PresenceUpdate extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'user',
        'guild_id',
        'status',
        'activities',
        'client_status',
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $visible = [
        'game',

        // @internal
        'member',
        'roles',
    ];

    /**
     * Gets the user attribute.
     *
     * @return User The user that had their presence updated.
     */
    protected function getUserAttribute(): User
    {
        if ($user = $this->discord->users->get('id', $this->attributes['user']->id)) {
            return $user;
        }

        return $this->attributePartHelper('user', User::class);
    }

    /**
     * Gets the guild attribute.
     *
     * @return Guild|null The guild that the user was in.
     */
    protected function getGuildAttribute(): ?Guild
    {
        return $this->discord->guilds->get('id', $this->guild_id);
    }

    /**
     * Gets the activities attribute.
     *
     * @return ExCollectionInterface<Activity>|Activity[]
     */
    protected function getActivitiesAttribute(): ExCollectionInterface
    {
        return $this->attributeCollectionHelper('activities', Activity::class);
    }

    /**
     * Gets the game attribute.
     *
     * @return Activity|null The game attribute.
     */
    protected function getGameAttribute(): ?Activity
    {
        return $this->activities->get('type', Activity::TYPE_PLAYING);
    }

    /**
     * Gets the client status attribute.
     *
     * @return ClientStatus The client status of the user.
     */
    protected function getClientStatusAttribute(): ClientStatus
    {
        return $this->attributePartHelper('client_status', ClientStatus::class);
    }

    /**
     * Gets the status of the user on their desktop client.
     *
     * @return string|null
     */
    protected function getDesktopStatusAttribute(): ?string
    {
        return $this->client_status->desktop ?? null;
    }

    /**
     * Gets the status of the user on their mobile client.
     *
     * @return string|null
     */
    protected function getMobileStatusAttribute(): ?string
    {
        return $this->client_status->mobile ?? null;
    }

    /**
     * Gets the status of the user on their web client.
     *
     * @return string|null
     */
    protected function getWebStatusAttribute(): ?string
    {
        return $this->client_status->web ?? null;
    }

    /**
     * Gets the status of the user on their VR client.
     *
     * @return string|null
     *
     * @since 10.54.0
     */
    protected function getVrStatusAttribute(): ?string
    {
        return $this->client_status->vr ?? null;
    }

    /**
     * Gets the status of the user on an embedded application.
     *
     * @since 10.68.0
     *
     * @return string|null
     */
    protected function getEmbeddedStatusAttribute(): ?string
    {
        $clientStatus = $this->attributePartHelper('client_status', ClientStatus::class);

        return $clientStatus->embedded ?? null;
    }

    /**
     * Returns the id attribute.
     *
     * @return string The user ID of the member.
     */
    protected function getIdAttribute(): string
    {
        return $this->user->id;
    }

    /**
     * Gets the member attribute.
     *
     * @return Member|null
     */
    protected function getMemberAttribute(): ?Member
    {
        if (isset($this->attributes['user']) && $guild = $this->guild) {
            return $guild->members->get('id', $this->attributes['user']->id);
        }

        return null;
    }

    /**
     * Returns the users roles.
     *
     * @return ExCollectionInterface<Role>|Role[]
     */
    protected function getRolesAttribute(): ExCollectionInterface
    {
        if ($member = $this->member) {
            return $member->roles;
        }

        return $this->discord->getCollectionClass()::for(Role::class);
    }
}
