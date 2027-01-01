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

namespace Discord\Parts\Guild;

use Discord\Enums\StickerFormatType;
use Discord\Enums\StickerType;
use Discord\Http\Exceptions\NoPermissionsException;
use Discord\Parts\Part;
use Discord\Parts\User\User;
use Discord\Repository\Guild\StickerRepository;
use React\Promise\PromiseInterface;
use Stringable;

use function React\Promise\reject;

/**
 * A sticker that can be sent in a Discord message.
 *
 * @link https://docs.discord.com/developers/resources/sticker#sticker-object-sticker-structure
 *
 * @since 7.0.0 Namespace moved from Channel to Guild
 * @since 6.0.0
 *
 * @property      string      $id          The identifier for the sticker.
 * @property      string|null $pack_id     For standard stickers, id of the pack the sticker is from.
 * @property      string      $name        The name of the sticker.
 * @property      ?string     $description The description of the sticker.
 * @property      array       $tags        Autocomplete/suggestion tags for the sticker (max 200 characters).
 * @property      int         $type        The type of sticker.
 * @property      int         $format_type The type of sticker format.
 * @property      bool|null   $available   Whether this guild sticker can be used, may be false due to loss of Server Boosts.
 * @property      string|null $guild_id    The identifier of the guild that owns the sticker.
 * @property-read Guild|null  $guild       The guild that owns the sticker.
 * @property-read string|null $user_id     The identifier of the user that uploaded the guild sticker.
 * @property      User|null   $user        The user that uploaded the guild sticker.
 * @property      int|null    $sort_value  The standard sticker's sort order within its pack.
 */
class Sticker extends Part implements Stringable
{
    /** An official sticker in a pack. */
    public const int TYPE_STANDARD = StickerType::Standard->value;
    /** A sticker uploaded to a guild for the guild's members. */
    public const int TYPE_GUILD = StickerType::Guild->value;

    public const int FORMAT_TYPE_PNG = StickerFormatType::Png->value;
    public const int FORMAT_TYPE_APNG = StickerFormatType::Apng->value;
    public const int FORMAT_TYPE_LOTTIE = StickerFormatType::Lottie->value;
    public const int FORMAT_TYPE_GIF = StickerFormatType::Gif->value;

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'id',
        'name',
        'tags',
        'type',
        'format_type',
        'description',
        'pack_id',
        'sort_value',
        'available',
        'guild_id',
        'user',
    ];

    /**
     * @inheritDoc
     */
    #[\Override]
    public function isPartial(): bool
    {
        $partial = array_filter($this->attributes, fn ($var) => isset($var));

        sort($partial);

        return array_keys($partial) === ['format_type', 'name', 'id'];
    }

    /**
     * Returns the guild attribute.
     *
     * @return Guild|null The guild the sticker belongs to.
     */
    protected function getGuildAttribute(): ?Guild
    {
        if (! isset($this->attributes['guild_id'])) {
            return null;
        }

        return $this->discord->guilds->get('id', $this->guild_id);
    }

    /**
     * Returns the user_id attribute.
     *
     * @return string|null The identifier of the user that uploaded the guild sticker.
     */
    protected function getUserIdAttribute(): ?string
    {
        return $this->attributes['user']->id ?? null;
    }

    /**
     * Gets the user that created the sticker.
     *
     * @return User|null
     */
    protected function getUserAttribute(): ?User
    {
        if (! isset($this->attributes['user'])) {
            return null;
        }

        if ($user = $this->discord->users->get('id', $this->attributes['user']->id)) {
            return $user;
        }

        return $this->attributePartHelper('user', User::class);
    }

    /**
     * Returns the tags attribute.
     *
     * @return array
     */
    protected function getTagsAttribute(): array
    {
        if ($this->attributes['tags'] ?? null) {
            return explode(', ', $this->attributes['tags']);
        }

        return [];
    }

    /**
     * Returns the URL for the sticker.
     *
     * @return string The URL to the sticker.
     */
    #[\Override]
    public function __toString(): string
    {
        $format = 'png';

        switch ($this->attributes['format_type']) {
            case self::FORMAT_TYPE_LOTTIE:
                $format = 'lottie';
                break;
            case self::FORMAT_TYPE_GIF:
                $format = 'gif';
                break;
        }

        return "https://cdn.discordapp.com/stickers/{$this->id}.{$format}";
    }

    /**
     * @inheritDoc
     *
     * @link https://docs.discord.com/developers/resources/sticker#modify-guild-sticker-json-params
     */
    #[\Override]
    public function getUpdatableAttributes(): array
    {
        return $this->makeOptionalAttributes([
            'name' => $this->name,
            'description' => $this->description,
            'tags' => $this->attributes['tags'],
        ]);
    }

    /**
     * Gets the originating repository of the part.
     *
     * @since 10.42.0
     *
     * @throws \Exception If the part does not have an originating repository.
     *
     * @return StickerRepository|null The repository, or null if required part data is missing.
     */
    #[\Override]
    public function getRepository(): StickerRepository|null
    {
        if (! isset($this->attributes['guild_id'])) {
            return null;
        }

        /** @var Guild $guild */
        $guild = $this->guild ?? $this->factory->part(Guild::class, ['id' => $this->attributes['guild_id']], true);

        return $guild->stickers;
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function save(?string $reason = null): PromiseInterface
    {
        if (isset($this->attributes['guild_id'])) {
            /** @var Guild $guild */
            $guild = $this->guild ?? $this->factory->part(Guild::class, ['id' => $this->attributes['guild_id']], true);

            if ($this->botperms = $guild->getBotPermissions()) {
                if ($this->user_id === $this->discord->user->id) {
                    if (! $this->botperms->create_guild_expressions && ! $this->botperms->manage_guild_expressions) {
                        return reject(new NoPermissionsException("You do not have permission to save changes to the sticker {$this->id} in guild {$guild->id}."));
                    }
                } elseif (! $this->botperms->manage_guild_expressions) {
                    return reject(new NoPermissionsException("You do not have permission to save changes to the sticker {$this->id} in guild {$guild->id}."));
                }
            }

            return $guild->stickers->save($this, $reason);
        }

        return parent::save($reason);
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function getRepositoryAttributes(): array
    {
        if ($this->type === self::TYPE_GUILD) {
            return [
                'guild_id' => $this->guild_id,
                'sticker_id' => $this->id,
            ];
        }

        return [
            'sticker_id' => $this->id,
        ];
    }
}
