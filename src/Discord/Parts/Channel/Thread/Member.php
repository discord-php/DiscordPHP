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

namespace Discord\Parts\Channel\Thread;

use Carbon\Carbon;
use Discord\Http\Endpoint;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Part;
use Discord\Parts\Guild\Member\Member as GuildMember;
use Discord\Parts\User\User;
use React\Promise\PromiseInterface;

/**
 * Represents a member that belongs to a thread. Not the same as a user nor a
 * guild member.
 *
 * @link https://docs.discord.com/developers/resources/channel#thread-member-object
 *
 * @since 7.0.0
 *
 * @property      string|null      $id             ID of the thread.
 * @property      string|null      $user_id        ID of the user that the member object represents.
 * @property-read User|null        $user           The user that the member object represents.
 * @property      Carbon           $join_timestamp The time that the member joined the thread.
 * @property      int              $flags          Flags relating to the member. Only used for client notifications.
 * @property-read GuildMember|null $member         Additional information about the user. The member field is only present when `with_member` is set to `true` when calling List Thread Members or Get Thread Member.
 *
 * @property-read string|null $guild_id The ID of the guild that the thread belongs to.
 * @property-read Guild|null  $guild    The guild that the thread belongs to.
 */
class Member extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'id',
        'user_id',
        'join_timestamp',
        'flags',
        'member',

        // @internal and events only
        'guild_id',
    ];

    /**
     * Returns the user that the member represents.
     *
     * @return User|null
     */
    protected function getUserAttribute(): ?User
    {
        return $this->discord->users->get('id', $this->user_id);
    }

    /**
     * Returns the time that the member joined the thread.
     *
     * @return Carbon
     *
     * @throws \Exception
     */
    protected function getJoinTimestampAttribute(): Carbon
    {
        return $this->attributeCarbonHelper('join_timestamp');
    }

    /**
     * Returns the guild member that the thread member represents.
     *
     * @return GuildMember|null
     *
     * @since 10.0.0
     */
    protected function getMemberAttribute(): ?GuildMember
    {
        if ($member = $this->attributePartHelper('member', GuildMember::class, isset($this->guild_id) ? ['guild_id' => $this->guild_id] : [])) {
            return $member;
        }

        if ($guild = $this->guild) {
            return $guild->members->get('id', $this->user_id);
        }

        return null;
    }

    /**
     * Returns the guild attribute based on internal `guild_id`.
     *
     * @return Guild|null The guild attribute.
     */
    protected function getGuildAttribute(): ?Guild
    {
        return $this->discord->guilds->get('id', $this->guild_id);
    }

    /**
     * Attempts to remove the member from the thread.
     *
     * @link https://docs.discord.com/developers/resources/channel#remove-thread-member
     *
     * @return PromiseInterface
     */
    public function remove(): PromiseInterface
    {
        return $this->http->delete(Endpoint::bind(Endpoint::THREAD_MEMBER, $this->id, $this->user_id));
    }
}
