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

/**
 * An Action Row is a non-interactive container component for other types of
 * components.
 * It has a type: 1 and a sub-array of components of other types.
 *
 * @link https://docs.discord.com/developers/components/reference#action-row
 *
 * @since 7.0.0
 *
 * @property int               $type       1 for action row component.
 * @property ComponentObject[] $components Up to 5 buttons or overflow menus, or one select component.
 */
class ActionRow extends Layout
{
    use ComponentsTrait;

    /** Usage of ActionRow in Modal is deprecated. Use `ComponentObject::Label` as the top-level container. */
    #[\Override]
    public const array USAGE = ['Message', 'Modal'];

    /**
     * Component type.
     *
     * @var int
     */
    #[\Override]
    protected $type = ComponentObject::TYPE_ACTION_ROW;

    /**
     * Creates a new action row.
     *
     * @return self
     */
    public static function new(): self
    {
        return new self();
    }

    /**
     * Adds a component to the action row.
     *
     * @param ComponentObject $component Component to add.
     *
     * @throws \InvalidArgumentException Component is not a valid type.
     * @throws \OverflowException        If the action row has more than 5 components.
     *
     * @since 10.19.0
     *
     * @return self
     */
    public function addComponent($component): self
    {
        if ($component instanceof ActionRow) {
            throw new \InvalidArgumentException('You cannot add another `ActionRow` to this action row.');
        }

        if ($component instanceof MenuActionItem) {
            throw new \InvalidArgumentException('A menu action item must be placed in an overflow menu group.');
        }

        foreach ($this->components as $existingComponent) {
            if (($component instanceof OverflowMenu && $existingComponent instanceof SelectMenu)
                || ($component instanceof SelectMenu && $existingComponent instanceof OverflowMenu)) {
                throw new \InvalidArgumentException('An overflow menu cannot share a row with a select menu.');
            }
        }

        if ($component instanceof SelectMenu) {
            foreach ($this->components as $existingComponent) {
                if ($existingComponent instanceof SelectMenu) {
                    throw new \InvalidArgumentException('You cannot add more than one select menu to an action row.');
                }
            }
        }

        if (count($this->components) >= 5) {
            throw new \OverflowException('You can only have 5 components per action row.');
        }

        $this->components[] = $component;

        return $this;
    }

    /**
     * Removes a component from the action row.
     *
     * @param ComponentObject $component Component to remove.
     *
     * @return self
     */
    public function removeComponent(ComponentObject $component): self
    {
        if (($idx = array_search($component, $this->components)) !== false) {
            array_splice($this->components, $idx, 1);
        }

        return $this;
    }

    /**
     * Removes all components from the action row.
     *
     * @return self
     */
    public function clearComponents(): self
    {
        $this->components = [];

        return $this;
    }

    /**
     * Returns all the components in the action row.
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
        $content = [
            'type' => $this->type,
            'components' => $this->components,
        ];

        if (isset($this->id)) {
            $content['id'] = $this->id;
        }

        return $content;
    }
}
