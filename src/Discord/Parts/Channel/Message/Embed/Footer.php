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

namespace Discord\Parts\Channel\Message\Embed;

use Discord\Parts\Part;

/**
 * The footer section of an embed.
 *
 * @link https://docs.discord.com/developers/resources/message#embed-object-embed-footer-structure
 *
 * @since 4.0.3
 *
 * @property      string       $text           Footer text.
 * @property      ?string|null $icon_url       URL of an icon for the footer. Must be https.
 * @property-read ?string|null $proxy_icon_url Proxied version of the icon URL.
 */
class Footer extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'text',
        'icon_url',
        'proxy_icon_url',
    ];
}
