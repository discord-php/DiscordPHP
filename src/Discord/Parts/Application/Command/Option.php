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

use Discord\Enums\ApplicationCommandOptionType;
use Discord\Helpers\ExCollectionInterface;
use Discord\Parts\Channel\Message\FileUpload;
use Discord\Parts\Part;

use function Discord\poly_strlen;

/**
 * Option represents an array of options that can be given to a command.
 *
 * @link https://docs.discord.com/developers/interactions/application-commands#application-command-object-application-command-option-structure
 *
 * @since 7.0.0
 *
 * @property int                                    $type                      Type of the option.
 * @property string                                 $name                      Name of the option.
 * @property ?string[]|null                         $name_localizations        Localization dictionary for the name field. Values follow the same restrictions as name.
 * @property string                                 $description               1-100 character description.
 * @property ?string[]|null                         $description_localizations Localization dictionary for the description field. Values follow the same restrictions as description.
 * @property bool|null                              $required                  If the parameter is required or optional--default false.
 * @property ExCollectionInterface<Choice>|Choice[] $choices                   Choices for STRING, INTEGER, and NUMBER types for the user to pick from, max 25. Only for slash commands.
 * @property ExCollectionInterface<Option>|Option[] $options                   Sub-options if applicable.
 * @property array|null                             $channel_types             If the option is a channel type, the channels shown will be restricted to these types.
 * @property int|float|null                         $min_value                 If the option is an INTEGER or NUMBER type, the minimum value permitted.
 * @property int|float|null                         $max_value                 If the option is an INTEGER or NUMBER type, the maximum value permitted.
 * @property int|null                               $min_length                For option type `STRING`, the minimum allowed length (minimum of `0`, maximum of `6000`).
 * @property int|null                               $max_length                For option type `STRING`, the maximum allowed length (minimum of `1`, maximum of `6000`).
 * @property bool|null                              $autocomplete              Enable autocomplete interactions for this option.
 * @property string[]|null                          $file_types                If the option is an ATTACHMENT type, the attachment types shown will be restricted to these types.
 *
 * @phpstan-property ExCollectionInterface<Choice> $choices
 * @phpstan-property ExCollectionInterface<Option> $options
 */
class Option extends Part
{
    public const int SUB_COMMAND = ApplicationCommandOptionType::SubCommand->value;
    public const int SUB_COMMAND_GROUP = ApplicationCommandOptionType::SubCommandGroup->value;
    public const int STRING = ApplicationCommandOptionType::String->value;
    /** Any integer between -2^53+1 and 2^53-1. */
    public const int INTEGER = ApplicationCommandOptionType::Integer->value;
    public const int BOOLEAN = ApplicationCommandOptionType::Boolean->value;
    public const int USER = ApplicationCommandOptionType::User->value;
    /** Includes all channel types + categories. */
    public const int CHANNEL = ApplicationCommandOptionType::Channel->value;
    public const int ROLE = ApplicationCommandOptionType::Role->value;
    /** Includes users and roles. */
    public const int MENTIONABLE = ApplicationCommandOptionType::Mentionable->value;
    /** Any double between -2^53 and 2^53. */
    public const int NUMBER = ApplicationCommandOptionType::Number->value;
    /** Attachment object. */
    public const int ATTACHMENT = ApplicationCommandOptionType::Attachment->value;

    /** Supported file types. */
    public const array SUPPORTED_FILE_TYPES = FileUpload::SUPPORTED_FILE_TYPES;
    /** Natively supported image file extensions. Subject to change. */
    public const array SUPPORTED_IMAGE_EXTENSIONS = FileUpload::SUPPORTED_IMAGE_EXTENSIONS;
    /** Natively supported video file extensions. Subject to change. */
    public const array SUPPORTED_VIDEO_EXTENSIONS = FileUpload::SUPPORTED_VIDEO_EXTENSIONS;
    /** Natively supported audio file extensions. Subject to change. */
    public const array SUPPORTED_AUDIO_EXTENSIONS = FileUpload::SUPPORTED_AUDIO_EXTENSIONS;

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'type',
        'name',
        'name_localizations',
        'description',
        'description_localizations',
        'required',
        'choices',
        'options',
        'channel_types',
        'min_value',
        'max_value',
        'min_length',
        'max_length',
        'autocomplete',
        'file_types',
    ];

    /**
     * Gets the choices attribute.
     *
     * @return ExCollectionInterface<Choice>|Choice[] A collection of choices.
     */
    protected function getChoicesAttribute(): ExCollectionInterface
    {
        return $this->attributeCollectionHelper('choices', Choice::class, 'name');
    }

    /**
     * Gets the options attribute.
     *
     * @return ExCollectionInterface<Option>|Option[] A collection of options.
     */
    protected function getOptionsAttribute(): ExCollectionInterface
    {
        return $this->attributeCollectionHelper('options', Option::class, 'name');
    }

    /**
     * Sets the type of the option.
     *
     * @param int|ApplicationCommandOptionType $type type of the option.
     *
     * @throws \InvalidArgumentException `$type` is not 1-11.
     *
     * @return self
     */
    public function setType(int|ApplicationCommandOptionType $type): self
    {
        if ($type instanceof ApplicationCommandOptionType) {
            $type = $type->value;
        }

        if ($type < 1 || $type > 11) {
            throw new \InvalidArgumentException('Invalid type provided.');
        }

        $this->type = $type;

        return $this;
    }

    /**
     * Sets the name of the option.
     * CHAT_INPUT command option names must match the following regex ^[-_\u02BC\p{L}\p{N}\p{sc=Deva}\p{sc=Thai}]{1,32}$ with the unicode flag set.
     * If there is a lowercase variant of any letters used, you must use those.
     * Characters with no lowercase variants and/or uncased letters are still allowed.
     *
     * @param string $name name of the option. Slash command option names are lowercase.
     *
     * @throws \LengthException `$name` is more than 32 characters.
     *
     * @return self
     */
    public function setName(string $name): self
    {
        if (poly_strlen($name) > 32) {
            throw new \LengthException('Name must be less than or equal to 32 characters.');
        }

        $this->name = $name;

        return $this;
    }

    /**
     * Sets the name of the option in another language.
     * CHAT_INPUT command option names must match the following regex ^[-_\u02BC\p{L}\p{N}\p{sc=Deva}\p{sc=Thai}]{1,32}$ with the unicode flag set.
     * If there is a lowercase variant of any letters used, you must use those.
     * Characters with no lowercase variants and/or uncased letters are still allowed.
     *
     * @param string      $locale Discord locale code.
     * @param string|null $name   Localized name of the option. Slash command option names are lowercase.
     *
     * @throws \LengthException `$name` is more than 32 characters.
     *
     * @return self
     */
    public function setNameLocalization(string $locale, ?string $name): self
    {
        if (isset($name) && poly_strlen($name) > 32) {
            throw new \LengthException('Name must be less than or equal to 32 characters.');
        }

        $this->attributes['name_localizations'][$locale] = $name;

        return $this;
    }

    /**
     * Sets the description of the option.
     *
     * @param string $description description of the option.
     *
     * @throws \LengthException `$description` is more than 100 characters.
     *
     * @return self
     */
    public function setDescription(string $description): self
    {
        if (poly_strlen($description) > 100) {
            throw new \LengthException('Description must be less than or equal to 100 characters.');
        }

        $this->description = $description;

        return $this;
    }

    /**
     * Sets the description of the option in another language.
     *
     * @param string      $locale      Discord locale code.
     * @param string|null $description Localized description of the option.
     *
     * @throws \LengthException `$description` is more than 100 characters.
     *
     * @return self
     */
    public function setDescriptionLocalization(string $locale, ?string $description): self
    {
        if (isset($description) && poly_strlen($description) > 100) {
            throw new \LengthException('Description must be less than or equal to 100 characters.');
        }

        $this->attributes['description_localizations'][$locale] = $description;

        return $this;
    }

    /**
     * Sets the requirement of the option.
     *
     * @param bool $required requirement of the option (default false)
     *
     * @return self
     */
    public function setRequired(bool $required = false): self
    {
        $this->required = $required;

        return $this;
    }

    /**
     * Sets the channel types of the option.
     *
     * @param array|null $types types of the channel.
     *
     * @return self
     */
    public function setChannelTypes(?array $types): self
    {
        $this->channel_types = $types;

        return $this;
    }

    /**
     * Sets multiple options to the option.
     *
     * @param Option[] $options The options.
     *
     * @throws \OverflowException Command exceeds maximum 25 sub options.
     *
     * @return self
     *
     * @since 10.42.0
     */
    public function setOptions($options = []): self
    {
        $this->attributes['options'] = [];

        return $this->addOptions($options);
    }

    /**
     * Adds multiple options to the option.
     *
     * @param Option[] $options The options.
     *
     * @throws \OverflowException Command exceeds maximum 25 sub options.
     *
     * @return self
     *
     * @since 10.42.0
     */
    public function addOptions($options): self
    {
        foreach ($options as $option) {
            $this->addOption($option);
        }

        return $this;
    }

    /**
     * Adds an option to the option.
     *
     * @param Option $option The option.
     *
     * @throws \OverflowException Command exceeds maximum 25 sub options.
     *
     * @return self
     */
    public function addOption(Option $option): self
    {
        if (count($this->options) >= 25) {
            throw new \OverflowException('Option can not have more than 25 parameters.');
        }

        $this->attributes['options'][] = $option->getRawAttributes();

        return $this;
    }

    /**
     * Sets multiple choices to the option (Only for slash commands).
     *
     * @param Choice[] $choices The choices.
     *
     * @throws \OverflowException Command exceeds maximum 25 choices.
     *
     * @return self
     *
     * @since 10.42.0
     */
    public function setChoices($choices = []): self
    {
        $this->attributes['choices'] = [];

        return $this->addChoices($choices);
    }

    /**
     * Adds multiple choices to the option (Only for slash commands).
     *
     * @param Choice[] $choices The choices.
     *
     * @throws \OverflowException Command exceeds maximum 25 choices.
     *
     * @return self
     *
     * @since 10.42.0
     */
    public function addChoices($choices): self
    {
        foreach ($choices as $choice) {
            $this->addChoice($choice);
        }

        return $this;
    }

    /**
     * Adds a choice to the option (Only for slash commands).
     *
     * @param Choice $choice The choice.
     *
     * @throws \OverflowException Command exceeds maximum 25 choices.
     *
     * @return self
     */
    public function addChoice(Choice $choice): self
    {
        if (count($this->choices ?? []) >= 25) {
            throw new \OverflowException('Option can only have a maximum of 25 Choices.');
        }

        $this->attributes['choices'][] = $choice->getRawAttributes();

        return $this;
    }

    /**
     * Removes an option.
     *
     * @param string|Option $option Option object or name to remove.
     *
     * @return self
     */
    public function removeOption($option): self
    {
        if ($option instanceof Option) {
            $option = $option->name;
        }

        $idx = array_find_key($this->attributes['options'] ?? [], static fn ($item): bool => $item['name'] === $option);

        if (null !== $idx) {
            unset($this->attributes['options'][$idx]);
        }

        return $this;
    }

    /**
     * Removes a choice (Only for slash commands).
     *
     * @param string|Choice $choice Choice object or name to remove.
     *
     * @return self
     */
    public function removeChoice($choice): self
    {
        if ($choice instanceof Choice) {
            $choice = $choice->name;
        }

        $idx = array_find_key($this->attributes['choices'] ?? [], static fn ($item): bool => $item['name'] === $choice);

        if (null !== $idx) {
            unset($this->attributes['choices'][$idx]);
        }

        return $this;
    }

    /**
     * Sets the minimum value permitted.
     *
     * @param int|float|null $min_value integer for INTEGER options, double for NUMBER options.
     *
     * @return self
     */
    public function setMinValue($min_value): self
    {
        $this->min_value = $min_value;

        return $this;
    }

    /**
     * Sets the maximum value permitted.
     *
     * @param int|float|null $max_value integer for INTEGER options, double for NUMBER options
     *
     * @return self
     */
    public function setMaxValue($max_value): self
    {
        $this->max_value = $max_value;

        return $this;
    }

    /**
     * Sets the minimum length permitted.
     *
     * @param int|null $min_length For option type `STRING`, the minimum allowed length (minimum of `0`).
     *
     * @throws \LogicException
     * @throws \LengthException
     *
     * @return self
     */
    public function setMinLength(?int $min_length): self
    {
        if (isset($min_length)) {
            if ($this->type !== self::STRING) {
                throw new \LogicException('Minimum length can be only set on Option type STRING.');
            } elseif ($min_length < 0 || $min_length > 6000) {
                throw new \LengthException('Minimum length must be between 0 and 6000 inclusive.');
            }
        }

        $this->min_length = $min_length;

        return $this;
    }

    /**
     * Sets the maximum length permitted.
     *
     * @param int|null $max_length For option type `STRING`, the maximum allowed length (minimum of `1`).
     *
     * @throws \LogicException
     * @throws \LengthException
     *
     * @return self
     */
    public function setMaxLength(?int $max_length): self
    {
        if (isset($max_length)) {
            if ($this->type !== self::STRING) {
                throw new \LogicException('Maximum length can be only set on Option type STRING.');
            } elseif ($max_length < 1 || $max_length > 6000) {
                throw new \LengthException('Maximum length must be between 1 and 6000 inclusive.');
            }
        }

        $this->max_length = $max_length;

        return $this;
    }

    /**
     * Sets the autocomplete interactions for this option.
     *
     * @param bool|null $autocomplete enable autocomplete interactions for this option.
     *
     * @throws \DomainException Command option type is not string/integer/number.
     *
     * @return self
     */
    public function setAutoComplete(?bool $autocomplete): self
    {
        if ($autocomplete) {
            if (! empty($this->attributes['choices'])) {
                throw new \DomainException('Autocomplete may not be set to true if choices are present.');
            }

            if (! in_array($this->type, [self::STRING, self::INTEGER, self::NUMBER])) {
                throw new \DomainException('Autocomplete may be only set to true if option type is STRING, INTEGER, or NUMBER.');
            }
        }

        $this->autocomplete = $autocomplete;

        return $this;
    }

    /**
     * Sets the supported file types for uploaded files. Use image, video, audio, or dot-prefixed extensions like .pdf.
     *
     * Discord recommends using the provided file groups. If you are specifying only extensions, you must include .jpg for image uploads, and both .mp4 and .mov for video uploads, due to mobile shenanigans.
     *
     * No validation is done to ensure that the file types are valid. You are responsible for checking MIME types and file extensions.
     *
     * @param string[]|null $file_types Supported file types for uploaded files.
     *
     * @return self
     *
     * @since 10.49.0
     */
    public function setFileTypes(?array $file_types = null): self
    {
        $this->file_types = $file_types;

        return $this;
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        $data = parent::jsonSerialize();

        if ($this->choices) {
            $data['choices'] = [];
            foreach ($this->choices as $choice) {
                $data['choices'][] = $choice->jsonSerialize();
            }
        }

        if ($this->options) {
            $data['options'] = [];
            foreach ($this->options as $option) {
                $data['options'][] = $option->jsonSerialize();
            }
        }

        return $data;
    }
}
