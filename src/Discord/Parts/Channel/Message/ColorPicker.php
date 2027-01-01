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

/**
 * A Color Picker is an interactive component for choosing a color. Color Pickers are available in modals and must be placed inside a Label.
 *
 * @link https://docs.discord.com/developers/components/reference#color-picker
 *
 * @since 10.76.0
 *
 * @property int       $type      28 for a color picker.
 * @property int       $id        Unique identifier for component.
 * @property string    $custom_id Developer-defined identifier for the input; 1-100 characters.
 * @property bool      $required  Whether a color is required to submit the modal; defaults to true.
 * @property ?int|null $default   Default color as an integer (0x000000-0xFFFFFF).
 * @property ?int|null $value     The submitted color as an integer (0x000000-0xFFFFFF), in a modal submit.
 */
class ColorPicker extends Interactive
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'type',
        'id',
        'custom_id',
        'required',
        'default',
        'value',
    ];

    /**
     * Returns whether a color is required to submit the modal, which Discord defaults to true.
     *
     * @return bool
     */
    protected function getRequiredAttribute(): bool
    {
        return $this->attributes['required'] ?? true;
    }
}
