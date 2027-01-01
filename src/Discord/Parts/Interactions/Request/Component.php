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
use Discord\Parts\Channel\Message\Component as MessageComponent;
use Discord\Parts\Guild\Emoji;
use Discord\Parts\Part;

/**
 * Represents a component received with a message or interaction.
 *
 * @link https://docs.discord.com/developers/components/reference#component-object
 *
 * @since 7.0.0
 * @deprecated 10.11.0 Use \Discord\Parts\Channel\Message\Component` instead.
 * @see \Discord\Parts\Channel\Message\Component
 *
 * @property int                                                        $type        Component type.
 * @property string|null                                                $custom_id   Developer-defined identifier for the component; max 100 characters. (Buttons, Select Menus)
 * @property bool|null                                                  $disabled    Whether the component is disabled; defaults to `false`. (Buttons, Select Menus)
 * @property int|null                                                   $style       A button style. (Buttons)
 * @property string|null                                                $label       Text that appears on the button; max 80 characters. (Buttons)
 * @property Emoji|null                                                 $emoji       Name, id, and animated. (Buttons)
 * @property string|null                                                $url         URL for link-style buttons. (Buttons)
 * @property object[]|null                                              $options     The choices in the select; max 25. (Select Menus)
 * @property string|null                                                $placeholder Custom placeholder text if nothing is selected; max 150 characters. (Select Menus, Text Inputs)
 * @property int|null                                                   $min_values  The minimum number of items that must be chosen; default 1, min 0, max 25. (Select Menus)
 * @property int|null                                                   $max_values  The maximum number of items that can be chosen; default 1, max 25. (Select Menus)
 * @property ExCollectionInterface<MessageComponent>|MessageComponent[] $components  A list of child components. (Action Rows)
 * @property int|null                                                   $min_length  Minimum input length for a text input. (Text Inputs)
 * @property int|null                                                   $max_length  Maximum input length for a text input. (Text Inputs)
 * @property bool|null                                                  $required    Whether this component is required to be filled; defaults to `true` (Text Inputs)
 * @property string|null                                                $value       Value for this component. (Text Inputs)
 *
 * @phpstan-property ExCollectionInterface<MessageComponent> $components
 */
class Component extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'type',
        'custom_id',
        'disabled',
        'style',
        'label',
        'emoji',
        'url',
        'options',
        'placeholder',
        'min_values',
        'max_values',
        'components',
        'min_length',
        'max_length',
        'required',
        'value',
    ];

    /**
     * Gets the sub-components of the component.
     *
     * @return ExCollectionInterface<MessageComponent>|MessageComponent[] $components
     */
    protected function getComponentsAttribute(): ExCollectionInterface
    {
        return $this->attributeTypedCollectionHelper(Component::class, 'components');
    }

    /**
     * Gets the partial emoji attribute.
     *
     * @return Emoji|null
     */
    protected function getEmojiAttribute(): ?Emoji
    {
        return $this->attributePartHelper('emoji', Emoji::class);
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
