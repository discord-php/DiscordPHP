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

namespace Discord\Repository\Guild;

use Discord\Http\Endpoint;
use Discord\Parts\Guild\Emoji;
use Discord\Repository\AbstractRepository;

/**
 * Contains emojis of a guild.
 *
 * @see Emoji
 * @see \Discord\Parts\Guild\Guild
 *
 * @since 4.0.2
 *
 * @method Emoji|null get(string $discrim, $key)
 * @method Emoji|null pull(string|int $key, $default = null)
 * @method Emoji|null first()
 * @method Emoji|null last()
 * @method Emoji|null find(callable $callback)
 */
class EmojiRepository extends AbstractRepository
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $endpoints = [
        'all' => Endpoint::GUILD_EMOJIS,
        'get' => Endpoint::GUILD_EMOJI,
        'create' => Endpoint::GUILD_EMOJIS,
        'delete' => Endpoint::GUILD_EMOJI,
        'update' => Endpoint::GUILD_EMOJI,
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $class = Emoji::class;
}
