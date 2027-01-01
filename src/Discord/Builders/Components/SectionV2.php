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
 * Section v2 components allow you to define up to 3 text display components with an optional
 * thumbnail on the left side and an optional thumbnail, button, or overflow menu on the right side.
 *
 * Supersedes the deprecated Section (type 9) component.
 *
 * @link https://docs.discord.com/developers/components/reference#section
 *
 * @since 10.78.0
 *
 * @property int                                $type               Component type 29.
 * @property int|null                           $id                 Optional component ID.
 * @property TextDisplay[]                      $components         One to three text display components.
 * @property Thumbnail|null                     $leading_accessory  Optional thumbnail shown before the text.
 * @property Thumbnail|Button|OverflowMenu|null $trailing_accessory Optional thumbnail, button, or overflow menu shown after the text.
 */
class SectionV2 extends Layout implements Contracts\ComponentV2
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
    protected $type = ComponentObject::TYPE_SECTION_V2;

    /**
     * Array of text display components.
     *
     * @var TextDisplay[]
     */
    protected $components = [];

    /**
     * Leading accessory component (Thumbnail).
     *
     * @var Thumbnail|null
     */
    protected $leading_accessory;

    /**
     * Trailing accessory component (Thumbnail, Button, or OverflowMenu).
     *
     * @var Thumbnail|Button|OverflowMenu|null
     */
    protected $trailing_accessory;

    /**
     * Creates a new section v2.
     *
     * @return self
     */
    public static function new(): self
    {
        return new self();
    }

    /**
     * Adds a text display component to the section.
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
     * Sets the leading accessory, shown before the text. Only a Thumbnail is allowed.
     *
     * @param Thumbnail|null $component Thumbnail component, or null to clear.
     *
     * @throws \InvalidArgumentException Component is not a Thumbnail.
     *
     * @return self
     */
    public function setLeadingAccessory(?ComponentObject $component): self
    {
        if ($component !== null && ! ($component instanceof Thumbnail)) {
            throw new \InvalidArgumentException('Leading accessory may only contain a Thumbnail component.');
        }

        $this->leading_accessory = $component;

        return $this;
    }

    /**
     * Sets the trailing accessory, shown after the text.
     * Only Thumbnail, Button, or OverflowMenu components are allowed.
     *
     * @param Thumbnail|Button|OverflowMenu|null $component Accessory component, or null to clear.
     *
     * @throws \InvalidArgumentException Component is not a Thumbnail, Button, or OverflowMenu.
     *
     * @return self
     */
    public function setTrailingAccessory(?ComponentObject $component): self
    {
        if ($component !== null && ! ($component instanceof Thumbnail || $component instanceof Button || $component instanceof OverflowMenu)) {
            throw new \InvalidArgumentException('Trailing accessory may only contain Thumbnail, Button, or OverflowMenu component.');
        }

        $this->trailing_accessory = $component;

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
     * Returns the leading accessory, or null if not set.
     *
     * @return Thumbnail|null
     */
    public function getLeadingAccessory(): ?Thumbnail
    {
        return $this->leading_accessory ?? null;
    }

    /**
     * Returns the trailing accessory, or null if not set.
     *
     * @return Thumbnail|Button|OverflowMenu|null
     */
    public function getTrailingAccessory(): ?ComponentObject
    {
        return $this->trailing_accessory ?? null;
    }

    /**
     * Returns the accessories that are set, leading first.
     *
     * @return ComponentObject[]
     */
    public function getAccessories(): array
    {
        return array_values(array_filter([$this->getLeadingAccessory(), $this->getTrailingAccessory()]));
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        if (empty($this->components)) {
            throw new \DomainException('Section must have at least one text component.');
        }

        $content = [
            'type' => $this->type,
            'components' => $this->components,
        ];

        if (isset($this->leading_accessory)) {
            $content['leading_accessory'] = $this->leading_accessory;
        }

        if (isset($this->trailing_accessory)) {
            $content['trailing_accessory'] = $this->trailing_accessory;
        }

        if (isset($this->id)) {
            $content['id'] = $this->id;
        }

        return $content;
    }
}
