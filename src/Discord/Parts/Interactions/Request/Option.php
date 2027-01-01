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

namespace Discord\Parts\Interactions\Request;

use Discord\Helpers\ExCollectionInterface;
use Discord\Parts\Part;

/**
 * Represents an option received with an interaction.
 *
 * @link https://docs.discord.com/developers/interactions/receiving-and-responding#interaction-object-application-command-interaction-data-option-structure
 *
 * @since 7.0.0
 *
 * @property string                                 $name    Name of the parameter.
 * @property int                                    $type    Type of the option.
 * @property string|int|float|bool|null             $value   Value of the option resulting from user input.
 * @property ExCollectionInterface<Option>|Option[] $options Present if this option is a group or subcommand.
 * @property bool|null                              $focused `true` if this option is the currently focused option for autocomplete.
 *
 * @phpstan-property ExCollectionInterface<Option> $options
 */
class Option extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'name',
        'type',
        'value',
        'options',
        'focused',
    ];

    /**
     * Gets the options of the interaction.
     *
     * @return ExCollectionInterface<Option>|Option[] $options
     */
    protected function getOptionsAttribute(): ExCollectionInterface
    {
        return $this->attributeCollectionHelper('options', Option::class, 'name');
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function getRepositoryAttributes(): array
    {
        return [];
    }
}
