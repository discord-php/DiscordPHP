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

namespace Discord\Parts\Channel\Message;

use Discord\Parts\Guild\Emoji;
use Discord\Parts\Part;

/**
 * Specified choices in a string select menu; max 25.
 *
 * @link https://docs.discord.com/developers/components/reference#string-select-select-option-structure
 *
 * @since 10.11.0
 *
 * @property string      $label       User-facing name of the option; max 100 characters.
 * @property string      $value       Dev-defined value of the option; max 100 characters.
 * @property string|null $description Additional description of the option; max 100 characters.
 * @property Emoji|null  $emoji       Partial emoji object: id, name, and animated
 * @property bool|null   $default     Will show this option as selected by default.
 */
class StringSelectOption extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'label',
        'value',
        'description',
        'emoji',
        'default',
    ];

    /**
     * Gets the `emoji` attribute.
     *
     * @return Emoji
     */
    protected function getEmojiAttribute(): Emoji
    {
        return $this->attributePartHelper('emoji', Emoji::class);
    }
}
