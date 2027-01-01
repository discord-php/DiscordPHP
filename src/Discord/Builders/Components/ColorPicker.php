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
 * A Color Picker is an interactive component for choosing a color. Color Pickers are available in modals and must be placed inside a Label.
 *
 * The submitted value is the chosen color as an integer (0x000000-0xFFFFFF).
 *
 * @link https://docs.discord.com/developers/components/reference#color-picker
 *
 * @since 10.76.0
 *
 * @property int        $type      28 for a color picker.
 * @property ?int|null  $id        Optional identifier for component.
 * @property string     $custom_id Developer-defined identifier for the input; 1-100 characters.
 * @property ?bool|null $required  Whether a color is required to submit the modal; Discord defaults to true when omitted.
 * @property ?int|null  $default   Default color as an integer (0x000000-0xFFFFFF).
 */
class ColorPicker extends Interactive
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public const array USAGE = ['Modal'];

    /** Smallest allowed color value. */
    public const int MIN_COLOR = 0x000000;

    /** Largest allowed color value. */
    public const int MAX_COLOR = 0xFFFFFF;

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $type = ComponentObject::TYPE_COLOR_PICKER;

    /**
     * Whether a color is required to submit the modal. Null omits the field, which Discord treats as true.
     *
     * @var bool|null
     */
    protected $required;

    /**
     * Default color.
     *
     * @var int|null
     */
    protected $default;

    /**
     * Creates a new color picker.
     *
     * @param string|null $custom_id custom ID of the color picker. If not given, a UUID will be used.
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(?string $custom_id = null)
    {
        $this->setCustomId($custom_id ?? self::generateUuid());
    }

    /**
     * Creates a new color picker component.
     *
     * @param string|null     $custom_id ID for the color picker.
     * @param int|string|null $default   Default color, as an integer or a hex string such as `#FF0000`.
     *
     * @return self
     */
    public static function new(?string $custom_id = null, int|string|null $default = null): self
    {
        $component = new self($custom_id);

        if ($default !== null) {
            $component->setDefault($default);
        }

        return $component;
    }

    /**
     * Sets whether a color is required to submit the modal.
     *
     * @param bool|null $required Null omits the field, which Discord treats as true.
     *
     * @return self
     */
    public function setRequired(?bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    /**
     * Sets the default color.
     *
     * @param int|string|null $default Color as an integer (0x000000-0xFFFFFF) or a hex string such as `#FF0000`, `FF0000` or `0xFF0000`.
     *
     * @throws \InvalidArgumentException The color is not a valid hex string.
     * @throws \OutOfRangeException      The color is outside 0x000000-0xFFFFFF.
     *
     * @return self
     */
    public function setDefault(int|string|null $default = null): self
    {
        if (is_string($default)) {
            $hex = preg_replace('/^(#|0x)/i', '', $default);

            if (! preg_match('/^[0-9a-f]{6}$/i', $hex)) {
                throw new \InvalidArgumentException('Color must be a 6 digit hex string.');
            }

            $default = (int) hexdec($hex);
        }

        if ($default !== null && ($default < self::MIN_COLOR || $default > self::MAX_COLOR)) {
            throw new \OutOfRangeException('Color must be between 0x000000 and 0xFFFFFF.');
        }

        $this->default = $default;

        return $this;
    }

    /**
     * Returns whether a color is required to submit the modal; true unless set to false.
     *
     * @return bool
     */
    public function isRequired(): bool
    {
        return $this->required ?? true;
    }

    /**
     * Returns the default color.
     *
     * @return int|null
     */
    public function getDefault(): ?int
    {
        return $this->default ?? null;
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        $content = [
            'type' => $this->type,
            'custom_id' => $this->custom_id,
        ];

        if (isset($this->required)) {
            $content['required'] = $this->required;
        }

        if (isset($this->default)) {
            $content['default'] = $this->default;
        }

        if (isset($this->id)) {
            $content['id'] = $this->id;
        }

        return $content;
    }
}
