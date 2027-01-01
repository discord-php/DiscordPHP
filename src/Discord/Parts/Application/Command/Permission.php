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

namespace Discord\Parts\Application\Command;

use Discord\Parts\Part;

/**
 * Application Command Permissions Class.
 *
 * @link https://docs.discord.com/developers/interactions/application-commands#application-command-permissions-object-application-command-permissions-structure
 *
 * @since 7.0.0
 *
 * @property string $id         The id of the role / user / channel
 * @property int    $type       Role / user / channel
 * @property bool   $permission True to allow, false, to disallow
 */
class Permission extends Part
{
    public const int TYPE_ROLE = 1;
    public const int TYPE_USER = 2;
    public const int TYPE_CHANNEL = 3;

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'id',
        'type',
        'permission',
    ];
}
