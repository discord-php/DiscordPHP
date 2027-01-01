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

use function Discord\poly_strlen;

/**
 * Thumbnail components allow you to add a thumbnail image to a section.
 *
 * @link https://docs.discord.com/developers/components/reference#thumbnail
 *
 * @since 10.5.0
 *
 * @property int               $type        11 for thumbnail component.
 * @property ?int|null         $id          Optional identifier for component.
 * @property UnfurledMediaItem $media       A url or attachment.
 * @property ?string|null      $description Alt text for the media, max 1024 characters.
 * @property ?bool|null        $spoiler     Whether the thumbnail should be a spoiler (or blurred out). Defaults to false.
 * @property ?int|null         $size        How big the thumbnail displays, one of the `SIZE_*` constants. Defaults to `SIZE_LARGE_RESPONSIVE`.
 */
class Thumbnail extends Content implements Contracts\ComponentV2
{
    #[\Override]
    public const array USAGE = ['Message'];

    /** Large on larger screens, medium on small screens (default). */
    public const int SIZE_LARGE_RESPONSIVE = 0;
    /** Large (85px). */
    public const int SIZE_LARGE = 1;
    /** Medium on larger screens, small on small screens. */
    public const int SIZE_MEDIUM_RESPONSIVE = 2;
    /** Medium (60px). */
    public const int SIZE_MEDIUM = 3;
    /** Small (40px). */
    public const int SIZE_SMALL = 4;

    /**
     * Component type.
     *
     * @var int
     */
    #[\Override]
    protected $type = ComponentObject::TYPE_THUMBNAIL;

    /**
     * Media item for the thumbnail.
     *
     * @var UnfurledMediaItem
     */
    protected $media;

    /**
     * Description for the thumbnail.
     *
     * @var string|null
     */
    protected $description;

    /**
     * Whether the thumbnail is a spoiler.
     *
     * @var bool|null
     */
    protected $spoiler;

    /**
     * Display size of the thumbnail.
     *
     * @var int|null
     */
    protected $size;

    /**
     * Creates a new thumbnail.
     *
     * @param string $url URL of the media item.
     *
     * @return self
     */
    public static function new(string $url): self
    {
        $component = new self();
        $component->setMedia($url);

        return $component;
    }

    /**
     * Sets the media item for the thumbnail.
     *
     * @param UnfurledMediaItem|string $url URL of the media item.
     *
     * @return self
     */
    public function setMedia(UnfurledMediaItem|string $media): self
    {
        if (is_string($media)) {
            $media = UnfurledMediaItem::new($media);
        }

        $this->media = $media;

        return $this;
    }

    /**
     * Sets the description for the thumbnail.
     *
     * @param string|null $description Description for the thumbnail (max 1024 characters).
     *
     * @throws \LengthException Description exceeds 1024 characters.
     *
     * @return self
     */
    public function setDescription(?string $description = null): self
    {
        if ($description !== null && poly_strlen($description) > 1024) {
            throw new \LengthException('Description cannot exceed 1024 characters.');
        }

        $this->description = $description;

        return $this;
    }

    /**
     * Sets whether the thumbnail is a spoiler.
     *
     * @param bool $spoiler Whether the thumbnail is a spoiler.
     *
     * @return self
     */
    public function setSpoiler(?bool $spoiler = true): self
    {
        $this->spoiler = $spoiler;

        return $this;
    }

    /**
     * Sets how big the thumbnail displays.
     *
     * @since 10.76.0
     *
     * @param int|null $size One of the `SIZE_*` constants, or null for Discord's default.
     *
     * @throws \InvalidArgumentException Unknown size.
     *
     * @return self
     */
    public function setSize(?int $size = null): self
    {
        if ($size !== null && ($size < self::SIZE_LARGE_RESPONSIVE || $size > self::SIZE_SMALL)) {
            throw new \InvalidArgumentException('Invalid thumbnail size.');
        }

        $this->size = $size;

        return $this;
    }

    /**
     * Returns the media item for the thumbnail.
     *
     * @return ?UnfurledMediaItem
     */
    public function getMedia(): ?UnfurledMediaItem
    {
        return $this->media ?? null;
    }

    /**
     * Returns the description for the thumbnail.
     *
     * @return string|null
     */
    public function getDescription(): ?string
    {
        return $this->description ?? null;
    }

    /**
     * Returns whether the thumbnail is a spoiler.
     *
     * @return bool
     */
    public function isSpoiler(): bool
    {
        return $this->spoiler ?? false;
    }

    /**
     * Returns how big the thumbnail displays.
     *
     * @since 10.76.0
     *
     * @return int|null
     */
    public function getSize(): ?int
    {
        return $this->size ?? null;
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        $content = [
            'type' => $this->type,
            'media' => $this->media,
        ];

        if (isset($this->description)) {
            $content['description'] = $this->description;
        }

        if (isset($this->spoiler)) {
            $content['spoiler'] = true;
        }

        if (isset($this->size)) {
            $content['size'] = $this->size;
        }

        if (isset($this->id)) {
            $content['id'] = $this->id;
        }

        return $content;
    }
}
