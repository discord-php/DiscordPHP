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

namespace Discord\Parts\Application\Command;

use Discord\Discord;
use Discord\Parts\Part;

use function Discord\poly_strlen;

/**
 * Choice represents a choice that can be given to a command.
 *
 * @link https://docs.discord.com/developers/interactions/application-commands#application-command-object-application-command-option-choice-structure
 *
 * @since 7.0.0
 *
 * @property string           $name               1-100 character choice name.
 * @property ?string[]|null   $name_localizations Localization dictionary for the name field. Values follow the same restrictions as name.
 * @property string|int|float $value              Value of the choice, up to 100 characters if string.
 */
class Choice extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'name',
        'name_localizations',
        'value',
    ];

    /**
     * Creates a new Choice builder.
     *
     * @param Discord          $discord
     * @param string           $name    name of the choice
     * @param string|int|float $value   value of the choice
     *
     * @return static
     */
    public static function new(Discord $discord, string $name, $value): self
    {
        return new static($discord, ['name' => $name, 'value' => $value]);
    }

    /**
     * Sets the name of the choice.
     *
     * @param string $name name of the choice
     *
     * @throws \LengthException `$name` is not 1-100 characters long.
     *
     * @return self
     */
    public function setName(string $name): self
    {
        $namelen = poly_strlen($name);
        if ($namelen < 1) {
            throw new \LengthException('Choice name can not be empty.');
        } elseif ($namelen > 100) {
            throw new \LengthException('Choice name must be less than or equal to 100 characters.');
        }

        $this->name = $name;

        return $this;
    }

    /**
     * Sets the name of the choice in another language.
     *
     * @link https://docs.discord.com/developers/reference#locales
     *
     * @param string      $locale Discord locale code.
     * @param string|null $name   Localized name of the choice.
     *
     * @throws \LengthException `$name` is not 1-100 characters long.
     *
     * @return self
     */
    public function setNameLocalization(string $locale, ?string $name): self
    {
        if (isset($name)) {
            $namelen = poly_strlen($name);
            if ($namelen < 1) {
                throw new \LengthException('Choice name can not be empty.');
            } elseif ($namelen > 100) {
                throw new \LengthException('Choice name must be less than or equal to 100 characters.');
            }
        }

        $this->attributes['name_localizations'][$locale] = $name;

        return $this;
    }

    /**
     * Sets the value of the choice.
     *
     * @param string|int|float $value value of the choice
     *
     * @throws \LengthException `string $value` is not 1-100 characters long.
     *
     * @return self
     */
    public function setValue($value): self
    {
        if (is_string($value) && poly_strlen($value) > 100) {
            throw new \LengthException('Choice value must be less than or equal to 100 characters.');
        }

        $this->value = $value;

        return $this;
    }
}
