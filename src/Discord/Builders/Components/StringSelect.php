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
 * Select menu for picking from defined text options.
 *
 * @link https://docs.discord.com/developers/components/reference#select-menus
 *
 * @since 10.0.0 Renamed from SelectMenu to StringSelect
 * @since 7.0.0
 *
 * @property int          $type        3 for string select.
 * @property Option[]     $options     Specified choices in a select menu; max 25.
 * @property ?string|null $placeholder Placeholder text if nothing is selected or default; max 150 characters.
 * @property ?int|null    $min_values  Minimum number of items that must be chosen (defaults to 1); min 0, max 25. Must be either omitted or at least `1` if `required` is omitted or `true`.
 * @property ?int|null    $max_values  Maximum number of items that can be chosen (defaults to 1); max 25.
 * @property ?bool|null   $required    Whether the string select is required to answer in a modal (defaults to true).
 * @property ?bool|null   $disabled    Whether select menu is disabled in a message (defaults to false). Using in a modal will result in an error.
 */
class StringSelect extends SelectMenu
{
    /**
     * Component type.
     *
     * @var int
     */
    #[\Override]
    protected $type = ComponentObject::TYPE_STRING_SELECT;

    /**
     * Array of options that the select menu has.
     *
     * @var Option[]
     */
    #[\Override]
    protected $options = [];

    /**
     * Sets whether the select menu is required. (Modal only).
     *
     * @param bool|null $required
     *
     * @return self
     */
    public function setRequired(?bool $required = null): self
    {
        $this->required = $required;

        return $this;
    }

    /**
     * Adds an option to the select menu. Maximum 25 options.
     *
     * @todo Deprecate Option in v11.
     * @since 10.46.0 Use SelectMenuOption instead of Option.
     *
     * @param SelectMenuOption $option Option to add.
     *
     * @throws \OverflowException
     * @throws \UnexpectedValueException
     *
     * @return self
     */
    public function addOption(Option $option): self
    {
        if (count($this->options) >= 25) {
            throw new \OverflowException('You can only have 25 options per select menu.');
        }

        $value = $option->getValue();

        // didn't wanna use a hashtable here so that we can keep the order of options
        foreach ($this->options as $other) {
            if ($other->getValue() === $value) {
                throw new \UnexpectedValueException('Another value already has the same value. These must not be the same.');
            }
        }

        $this->options[] = $option;

        return $this;
    }

    /**
     * Removes an option from the select menu.
     *
     * @todo Deprecate Option in v11.
     * @since 10.46.0 Use SelectMenuOption instead of Option.
     *
     * @param Option $option Option to remove.
     *
     * @return self
     */
    public function removeOption(Option $option): self
    {
        if (($idx = array_search($option, $this->options)) !== false) {
            array_splice($this->options, $idx, 1);
        }

        return $this;
    }

    /**
     * Returns the array of options that the select menu has.
     *
     * @return array
     */
    #[\Override]
    public function getOptions(): array
    {
        return $this->options;
    }
}
