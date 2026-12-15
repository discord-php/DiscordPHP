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

namespace Discord\Builders;

use Discord\Builders\Components\ComponentObject;

/**
 * Trait for builders that use components.
 *
 * @since 10.42.0
 */
trait ComponentsTrait
{
    /**
     * Components of the builder. A builder may leave them unset (null) until one is added.
     *
     * @var ComponentObject[]|null
     */
    protected $components = [];

    /**
     * Sets the components of the builder. An empty array or null clears them: on a message edit,
     * that removes the message's existing components.
     *
     * @since 10.42.0
     *
     * @param ComponentObject[]|null $components Components to set.
     *
     * @throws \InvalidArgumentException Component is not a valid type.
     * @throws \OverflowException        Builder exceeds component limits.
     *
     * @return self
     */
    public function setComponents($components = null)
    {
        $this->components = [];

        return $components ? $this->addComponents($components) : $this;
    }

    /**
     * Adds the components to the builder.
     *
     * @since 10.42.0
     *
     * @param ComponentObject[] $components Components to add.
     *
     * @throws \InvalidArgumentException Component is not a valid type.
     * @throws \OverflowException        Builder exceeds component limits.
     *
     * @return self
     */
    public function addComponents($components)
    {
        foreach ($components as $component) {
            $this->addComponent($component);
        }

        return $this;
    }

    /**
     * Adds a component to the builder.
     *
     * @since 10.42.0
     *
     * @param ComponentObject $component Component to add.
     *
     * @throws \InvalidArgumentException Component is not a valid type.
     * @throws \OverflowException        Builder exceeds component limits.
     *
     * @return self
     */
    abstract public function addComponent($component);
}
