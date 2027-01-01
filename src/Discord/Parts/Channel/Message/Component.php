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

use Discord\Enums\ComponentType;
use Discord\Helpers\ExCollectionInterface;
use Discord\Parts\Part;

/**
 * Components allow you to style and structure your messages, modals, and interactions.
 * They are interactive elements that can create rich user experiences in your Discord applications.
 *
 * Components are a field on the message object and modal.
 * You can use them when creating messages or responding to an interaction, like an application command.
 *
 * @link https://docs.discord.com/developers/components/reference#what-is-a-component
 *
 * @since 10.11.0
 *
 * @property int         $type The type of the component.
 * @property string|null $id   32 bit integer used as an optional identifier for component.
 *
 * @property-read ExCollectionInterface<Component>|Component[] $components Child components, or an empty collection.
 * @property-read Component|null                               $component  The wrapped component, if present.
 */
class Component extends Part
{
    /**
     * Available components and their respective classes.
     *
     * @var array<int, string>
     */
    public const array TYPES = [
        0 => Component::class, // Fallback for unknown types
        ComponentType::ActionRow->value => ActionRow::class,
        ComponentType::Button->value => Button::class,
        ComponentType::StringSelect->value => StringSelect::class,
        ComponentType::TextInput->value => TextInput::class,
        ComponentType::UserSelect->value => UserSelect::class,
        ComponentType::RoleSelect->value => RoleSelect::class,
        ComponentType::MentionableSelect->value => MentionableSelect::class,
        ComponentType::ChannelSelect->value => ChannelSelect::class,
        ComponentType::Section->value => Section::class,
        ComponentType::TextDisplay->value => TextDisplay::class,
        ComponentType::Thumbnail->value => Thumbnail::class,
        ComponentType::MediaGallery->value => MediaGallery::class,
        ComponentType::File->value => File::class,
        ComponentType::Separator->value => Separator::class,
        ComponentType::Container->value => Container::class,
        ComponentType::Label->value => Label::class,
        ComponentType::FileUpload->value => FileUpload::class,
        ComponentType::RadioGroup->value => RadioGroup::class,
        ComponentType::CheckboxGroup->value => CheckboxGroup::class,
        ComponentType::Checkbox->value => Checkbox::class,
        ComponentType::Collapsible->value => Collapsible::class,
        ComponentType::OverflowMenu->value => OverflowMenu::class,
        ComponentType::MenuActionItem->value => MenuActionItem::class,
        ComponentType::ColorPicker->value => ColorPicker::class,
        ComponentType::SectionV2->value => SectionV2::class,
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'type',
        'id',
    ];

    /**
     * Gets the components.
     *
     * @return ExCollectionInterface<Component>|Component[]
     */
    protected function getComponentsAttribute(): ExCollectionInterface
    {
        return $this->attributeTypedCollectionHelper(Component::class, 'components');
    }

    /**
     * Gets the component.
     */
    public function getComponentAttribute(): ?Component
    {
        return $this->attributePartHelper('component', ComponentType::classFor($this->attributes['component']->type ?? null));
    }
}
