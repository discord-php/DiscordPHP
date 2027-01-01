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

use Discord\Builders\ComponentsTrait;
use JsonSerializable;

/**
 * Represents an item in a collapsible component.
 *
 * @link https://docs.discord.com/developers/components/reference#collapsible-item-structure
 *
 * @since 10.74.0
 */
class CollapsibleItem implements JsonSerializable
{
    use ComponentsTrait;

    /**
     * The item's title.
     *
     * @var string
     */
    protected $label;

    /**
     * Optional description for the item.
     *
     * @var string|null
     */
    protected $description;

    /**
     * Whether the item is expanded by default.
     *
     * @var bool|null
     */
    protected $expanded;

    /**
     * Creates a new collapsible item.
     *
     * @param string      $label       The item's title.
     * @param string|null $description Optional description for the item.
     * @param bool        $expanded    Whether the item is expanded by default.
     *
     * @return self
     */
    public static function new(string $label, ?string $description = null, bool $expanded = false): self
    {
        $item = new self();
        $item->setLabel($label);
        $item->setDescription($description);

        if ($expanded) {
            $item->setExpanded();
        }

        return $item;
    }

    /**
     * Sets the item's title.
     *
     * @param string $label The item's title.
     *
     * @return self
     */
    public function setLabel(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    /**
     * Returns the item's title.
     *
     * @return string
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * Sets the item's description.
     *
     * @param string|null $description Optional description for the item.
     *
     * @return self
     */
    public function setDescription(?string $description = null): self
    {
        $this->description = $description;

        return $this;
    }

    /**
     * Returns the item's description.
     *
     * @return string|null
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * Sets whether the item is expanded by default.
     *
     * @param bool|null $expanded Whether the item is expanded by default. Defaults to false on Discord's side.
     *
     * @return self
     */
    public function setExpanded(?bool $expanded = true): self
    {
        $this->expanded = $expanded;

        return $this;
    }

    /**
     * Returns whether the item is expanded by default.
     *
     * @return bool
     */
    public function isExpanded(): bool
    {
        return $this->expanded ?? false;
    }

    /**
     * Adds a component shown when the item is expanded.
     *
     * Interactive components are wrapped in an action row.
     *
     * @param ActionRow|Interactive|OverflowMenu|Section|SectionV2|TextDisplay|MediaGallery|File|Separator $component Component to add.
     *
     * @throws \InvalidArgumentException Component is not a valid type.
     *
     * @return self
     */
    public function addComponent($component): self
    {
        if ($component instanceof Interactive || $component instanceof OverflowMenu) {
            $component = ActionRow::new()->addComponent($component);
        }

        if (! ($component instanceof ActionRow || $component instanceof Section || $component instanceof SectionV2 || $component instanceof TextDisplay || $component instanceof MediaGallery || $component instanceof File || $component instanceof Separator)) {
            throw new \InvalidArgumentException('Invalid component type.');
        }

        $this->components[] = $component;

        return $this;
    }

    /**
     * Returns the components shown when the item is expanded.
     *
     * @return ComponentObject[]
     */
    public function getComponents(): array
    {
        return $this->components;
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        if ($this->components === []) {
            throw new \DomainException('Collapsible item must have at least one component.');
        }

        $data = [
            'label' => $this->label,
            'components' => $this->components,
        ];

        if ($this->description !== null) {
            $data['description'] = $this->description;
        }

        if ($this->expanded !== null) {
            $data['expanded'] = $this->expanded;
        }

        return $data;
    }
}
