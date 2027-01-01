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

namespace Discord\Parts\User;

use Discord\Parts\Part;

/**
 * The data for the user's avatar decoration.
 *
 * @link https://docs.discord.com/developers/resources/user#avatar-decoration-data-object
 *
 * @property string $asset  The avatar decoration hash.
 * @property string $sku_id The id of the avatar decoration's SKU.
 */
class AvatarDecorationData extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'asset',
        'sku_id',
    ];
}
