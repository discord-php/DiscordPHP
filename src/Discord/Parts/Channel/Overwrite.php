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

namespace Discord\Parts\Channel;

use Discord\Parts\Part;
use Discord\Parts\Permissions\ChannelPermission;

/**
 * Channel Overwrite Class.
 *
 * @link https://docs.discord.com/developers/resources/channel#overwrite-object
 *
 * @since 3.1.1
 *
 * @property string            $id    The unique identifier of the user/role that the overwrite applies to.
 * @property int               $type  The type of part that the overwrite applies to.
 * @property ChannelPermission $allow The allow permissions.
 * @property ChannelPermission $deny  The deny permissions.
 *
 * @property string $channel_id The unique identifier of the channel that the overwrite belongs to.
 */
class Overwrite extends Part
{
    public const int TYPE_ROLE = 0;
    public const int TYPE_MEMBER = 1;

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'id',
        'type',
        'allow',
        'deny',

        // @internal
        'channel_id',
    ];

    /**
     * Sets the allow attribute of the role.
     *
     * @param ChannelPermission|int $allow
     */
    protected function setAllowAttribute($allow): void
    {
        if (! ($allow instanceof ChannelPermission)) {
            $allow = $this->createOf(ChannelPermission::class, ['bitwise' => $allow]);
        }

        $this->attributes['allow'] = $allow;
    }

    /**
     * Gets the allow attribute of the role.
     *
     * @return ChannelPermission
     */
    protected function getAllowAttribute(): ChannelPermission
    {
        return $this->attributePartHelper('allow', ChannelPermission::class);
    }

    /**
     * Sets the deny attribute of the role.
     *
     * @param ChannelPermission|int $deny
     */
    protected function setDenyAttribute($deny): void
    {
        if (! ($deny instanceof ChannelPermission)) {
            $deny = $this->createOf(ChannelPermission::class, ['bitwise' => $deny]);
        }

        $this->attributes['deny'] = $deny;
    }

    /**
     * Gets the deny attribute of the role.
     *
     * @return ChannelPermission
     */
    protected function getDenyAttribute(): ChannelPermission
    {
        return $this->attributePartHelper('deny', ChannelPermission::class);
    }

    /**
     * @inheritDoc
     *
     * @see Channel::getUpdatableAttributes()
     */
    #[\Override]
    public function getUpdatableAttributes(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'allow' => $this->allow->bitwise,
            'deny' => $this->deny->bitwise,
        ];
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function getRepositoryAttributes(): array
    {
        return [
            'overwrite_id' => $this->id,
        ];
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function getRawAttributes(): array
    {
        $attributes = $this->attributes;
        $attributes['allow'] = $this->attributes['allow']->bitwise;
        $attributes['deny'] = $this->attributes['deny']->bitwise;

        return $attributes;
    }
}
