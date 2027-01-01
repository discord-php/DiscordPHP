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

/**
 * A Collapsible is a layout component that expands or collapses to show or hide its child components.
 *
 * Collapsibles are only available in messages.
 *
 * @link https://docs.discord.com/developers/components/reference#collapsible
 *
 * @since 10.74.0
 *
 * @property int               $type  24 for a collapsible component.
 * @property ?int|null         $id    Optional identifier for component.
 * @property CollapsibleItem[] $items 1 to 10 collapsible items.
 */
class Collapsible extends Layout implements Contracts\ComponentV2
{
    #[\Override]
    public const array USAGE = ['Message'];

    /**
     * Component type.
     *
     * @var int
     */
    #[\Override]
    protected $type = ComponentObject::TYPE_COLLAPSIBLE;

    /**
     * Items displayed in the collapsible.
     *
     * @var CollapsibleItem[]
     */
    protected $items = [];

    /**
     * Creates a new collapsible.
     *
     * @return self
     */
    public static function new(): self
    {
        return new self();
    }

    /**
     * Adds an item to the collapsible.
     *
     * @param CollapsibleItem|string $item        Collapsible item, or the label of a new item.
     * @param string|null            $description Optional description for a new item.
     * @param bool                   $expanded    Whether a new item is expanded by default.
     * @param ComponentObject[]      $components  Components shown when a new item is expanded.
     *
     * @throws \OverflowException        Collapsible exceeds 10 items.
     * @throws \InvalidArgumentException A component is not a valid type.
     *
     * @return self
     */
    public function addItem(CollapsibleItem|string $item, ?string $description = null, bool $expanded = false, array $components = []): self
    {
        if (count($this->items) >= 10) {
            throw new \OverflowException('You can only have 10 items per collapsible.');
        }

        if (is_string($item)) {
            $item = CollapsibleItem::new($item, $description, $expanded)->addComponents($components);
        }

        $this->items[] = $item;

        return $this;
    }

    /**
     * Adds multiple items to the collapsible.
     *
     * @param CollapsibleItem[] $items Items to add.
     *
     * @throws \OverflowException Collapsible exceeds 10 items.
     *
     * @return self
     */
    public function addItems(array $items): self
    {
        foreach ($items as $item) {
            $this->addItem($item);
        }

        return $this;
    }

    /**
     * Replaces the items of the collapsible.
     *
     * @param CollapsibleItem[] $items Items to set.
     *
     * @throws \OverflowException Collapsible exceeds 10 items.
     *
     * @return self
     */
    public function setItems(array $items = []): self
    {
        $this->items = [];

        return $this->addItems($items);
    }

    /**
     * Returns all the items in the collapsible.
     *
     * @return CollapsibleItem[]
     */
    public function getItems(): array
    {
        return $this->items;
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        if ($this->items === []) {
            throw new \DomainException('Collapsible must have at least one item.');
        }

        $content = [
            'type' => $this->type,
            'items' => $this->items,
        ];

        if ($this->id !== null) {
            $content['id'] = $this->id;
        }

        return $content;
    }
}
