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

namespace Discord\Builders\Components;

use Discord\Enums\ComponentType;

/**
 * Components allow you to style and structure your messages, modals, and interactions.
 * They are interactive elements that can create rich user experiences in your Discord applications.
 *
 * Components are a field on the message object and modal.
 * You can use them when creating messages or responding to an interaction, like an application command.
 *
 * @link https://docs.discord.com/developers/components/reference#component-object
 *
 * @since 10.9.0
 */
abstract class ComponentObject extends Component
{
    /**
     * Usage contexts for the component.
     *
     * @var string[]
     */
    public const array USAGE = [];

    /**
     * Available components and their respective classes.
     *
     * @var array<int, string>
     */
    public const array TYPES = [
        0 => ComponentObject::class, // Fallback for unknown types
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

    /** Container to display a row of interactive components. */
    #[\Override]
    public const int TYPE_ACTION_ROW = ComponentType::ActionRow->value;
    /** Button object. */
    #[\Override]
    public const int TYPE_BUTTON = ComponentType::Button->value;
    /** Select menu for picking from defined text options. */
    #[\Override]
    public const int TYPE_STRING_SELECT = ComponentType::StringSelect->value;
    /** Text input object. */
    #[\Override]
    public const int TYPE_TEXT_INPUT = ComponentType::TextInput->value;
    /** Select menu for users. */
    #[\Override]
    public const int TYPE_USER_SELECT = ComponentType::UserSelect->value;
    /** Select menu for roles. */
    #[\Override]
    public const int TYPE_ROLE_SELECT = ComponentType::RoleSelect->value;
    /** Select menu for mentionables (users and roles). */
    #[\Override]
    public const int TYPE_MENTIONABLE_SELECT = ComponentType::MentionableSelect->value;
    /** Select menu for channels. */
    #[\Override]
    public const int TYPE_CHANNEL_SELECT = ComponentType::ChannelSelect->value;

    // Requires IS_COMPONENTS_V2 flag
    /** Container to display text alongside an accessory component. See also TYPE_SECTION_V2. */
    #[\Override]
    public const int TYPE_SECTION = ComponentType::Section->value;
    /** Markdown text. */
    #[\Override]
    public const int TYPE_TEXT_DISPLAY = ComponentType::TextDisplay->value;
    /** Small image that can be used as an accessory. */
    #[\Override]
    public const int TYPE_THUMBNAIL = ComponentType::Thumbnail->value;
    /** Display images and other media. */
    #[\Override]
    public const int TYPE_MEDIA_GALLERY = ComponentType::MediaGallery->value;
    /** Displays an attached file. */
    #[\Override]
    public const int TYPE_FILE = ComponentType::File->value;
    /** Component to add vertical padding between other components. */
    #[\Override]
    public const int TYPE_SEPARATOR = ComponentType::Separator->value;
    /** Undocumented. */
    #[\Override]
    public const int TYPE_CONTENT_INVENTORY_ENTRY = ComponentType::ContentInventoryEntry->value;
    /** Container that visually groups a set of components. */
    #[\Override]
    public const int TYPE_CONTAINER = ComponentType::Container->value;

    /** Container associating a label and description with a component. */
    #[\Override]
    public const int TYPE_LABEL = ComponentType::Label->value;
    /** Component for uploading files. */
    #[\Override]
    public const int TYPE_FILE_UPLOAD = ComponentType::FileUpload->value;
    /** Undocumented. Used by the client for checkpoint. */
    #[\Override]
    public const int TYPE_CHECKPOINT_CARD = ComponentType::CheckpointCard->value;

    /** Single-choice set of radio options. */
    public const int TYPE_RADIO_GROUP = ComponentType::RadioGroup->value;
    /** Multi-select group of checkboxes. */
    public const int TYPE_CHECKBOX_GROUP = ComponentType::CheckboxGroup->value;
    /** Single checkbox for binary choice. */
    public const int TYPE_CHECKBOX = ComponentType::Checkbox->value;
    /** Expandable group of components. */
    public const int TYPE_COLLAPSIBLE = ComponentType::Collapsible->value;
    /** Opens a grouped menu of actions. */
    public const int TYPE_OVERFLOW_MENU = ComponentType::OverflowMenu->value;
    /** An action within an overflow menu. */
    public const int TYPE_MENU_ACTION_ITEM = ComponentType::MenuActionItem->value;
    /** Color picker for choosing a color in a modal. */
    public const int TYPE_COLOR_PICKER = ComponentType::ColorPicker->value;
    /** Container to display text with optional leading and trailing accessories. */
    public const int TYPE_SECTION_V2 = ComponentType::SectionV2->value;

    /**
     * The type of the component.
     *
     * @var int
     */
    protected $type;

    /**
     * 32 bit integer used as an optional identifier for component.
     *
     * @var int|null
     */
    protected $id;

    /**
     * Retrieves the type of the component.
     *
     * @return int
     */
    #[\Override]
    public function getType(): int
    {
        return $this->type;
    }

    /**
     * The id field is optional and is used to identify components in the response from an interaction. The id must be unique within the message and is generated sequentially if left empty. Generation of ids won't use another id that exists in the message if you have one defined for another component. Sending components with an id of 0 is allowed but will be treated as empty and replaced by the API. 	32 bit integer used as an optional identifier for component.
     *
     * @param string|null $id 32 bit integer used as an optional identifier for component.
     */
    protected function setId(?string $id = null): self
    {
        $this->id = $id;

        return $this;
    }
}
