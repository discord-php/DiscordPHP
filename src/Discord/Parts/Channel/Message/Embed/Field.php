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
 * A field of an embed object.
 *
 * @link https://docs.discord.com/developers/resources/message#embed-object-embed-field-structure
 *
 * @since 4.0.3
 *
 * @property string     $name   The name of the field.
 * @property string     $value  The value of the field.
 * @property ?bool|null $inline Whether the field should be displayed in-line.
 */
class Field extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'name',
        'value',
        'inline',
    ];

    /**
     * Gets the inline attribute.
     *
     * @return bool The inline attribute.
     *
     * @todo v11 Return bool|null and exclude field from json serialization if null.
     */
    protected function getInlineAttribute(): bool
    {
        return (bool) ($this->attributes['inline'] ?? false);
    }
}
