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
 * Section components allow you to define up to 3 text display components and add a thumbnail, button, or overflow menu to the right side.
 *
 * @link https://docs.discord.com/developers/components/reference#section
 *
 * @since 10.5.0
 * Note: Discord recommends SectionV2 for new work, which adds a leading accessory. Section keeps working.
 *
 * @property int                                $type       Component type 9.
 * @property int|null                           $id         Optional component ID.
 * @property TextDisplay[]                      $components One to three text display components.
 * @property Thumbnail|Button|OverflowMenu|null $accessory  Optional until serialization; only these types are allowed.
 */
class Section extends Layout implements Contracts\ComponentV2
{
    use ComponentsTrait;

    #[\Override]

    public const array USAGE = ['Message'];

    /**
     * Component type.
     *
     * @var int
     */
    #[\Override]
    protected $type = ComponentObject::TYPE_SECTION;

    /**
     * Array of text display components.
     *
     * @var TextDisplay[]
     */
    protected $components = [];

    /**
     * Accessory component (Thumbnail, Button, or OverflowMenu).
     *
     * @var Thumbnail|Button|OverflowMenu|null
     */
    protected $accessory;

    /**
     * Creates a new section.
     *
     * @return self
     */
    public static function new(): self
    {
        return new self();
    }

    /**
     * Adds a text display component to the section.
     * Text displays can only be used within sections.
     * Use setAccessory() instead for Thumbnail, Button, or OverflowMenu.
     *
     * @param TextDisplay|string $component Text display component to add.
     *
     * @throws \InvalidArgumentException Component is not a TextDisplay.
     * @throws \OverflowException        Section exceeds 3 text components.
     *
     * @return self
     */
    public function addComponent($component): self
    {
        if (is_string($component)) {
            $component = TextDisplay::new($component);
        }

        if (! ($component instanceof TextDisplay)) {
            throw new \InvalidArgumentException('Section can only contain TextDisplay components.');
        }

        if (count($this->components) >= 3) {
            throw new \OverflowException('You can only have 3 text components per section.');
        }

        $this->components[] = $component;

        return $this;
    }

    /**
     * Sets the accessory component of the section.
     * Only Thumbnail, Button, or OverflowMenu components can be used as accessories.
     *
     * @param Thumbnail|Button|OverflowMenu $component Thumbnail, Button, or OverflowMenu component.
     *
     * @throws \InvalidArgumentException Component is not a Thumbnail, Button, or OverflowMenu.
     *
     * @return self
     */
    public function setAccessory(ComponentObject $component): self
    {
        if (! ($component instanceof Thumbnail || $component instanceof Button || $component instanceof OverflowMenu)) {
            throw new \InvalidArgumentException('Accessory may only contain Thumbnail, Button, or OverflowMenu component.');
        }
        $this->accessory = $component;

        return $this;
    }

    /**
     * Returns all the text components in the section.
     *
     * @return TextDisplay[]
     */
    public function getComponents(): array
    {
        return $this->components;
    }

    /**
     * Returns the accessory component, or null if not yet set.
     *
     * @return Thumbnail|Button|OverflowMenu|null
     *
     * @since 10.77.0
     */
    public function getAccessory(): ?ComponentObject
    {
        return $this->accessory ?? null;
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

        if (! isset($this->accessory)) {
            throw new \DomainException('Section must have an accessory component set.');
        }
        $content['accessory'] = $this->accessory;

        if (isset($this->id)) {
            $content['id'] = $this->id;
        }

        return $content;
    }
}
