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

namespace Discord\Parts\Channel\Message;

use Discord\Parts\Part;

/**
 * A url or attachment, except in the case of File, which only supports attachment.
 *
 * @link https://docs.discord.com/developers/components/reference#unfurled-media-item-structure
 *
 * @since 10.11.0
 *
 * @property-read ContentScanMetadata|null $content_scan_metadata Discord scanning result, when available. May arrive in a later message update.
 * @property      string                   $url                   Supports arbitrary urls and attachment://<filename> references.
 * @property      ?string|null             $proxy_url             The proxied url of the media item. This field is ignored and provided by the API as part of the response.
 * @property      ?int|null                $height                The height of the media item. This field is ignored and provided by the API as part of the response.
 * @property      ?int|null                $width                 The width of the media item. This field is ignored and provided by the API as part of the response.
 * @property      ?string|null             $placeholder           Thumbhash (https://evanw.github.io/thumbhash/) placeholder (if image or video). This field is ignored and provided by the API as part of the response.
 * @property      ?int|null                $placeholder_version   Version of the placeholder (if image or video). This field is ignored and provided by the API as part of the response.
 * @property      ?string|null             $content_type          The media type of the content. This field is ignored and provided by the API as part of the response.
 * @property      ?int|null                $flags                 Unfurled media item flags combined as a bitfield. This field is ignored and provided by the API as part of the response.
 * @property      ?string|null             $attachment_id         The id of the uploaded attachment. Only present if the media item was uploaded as an attachment. This field is ignored and provided by the API as part of the response.
 */
class UnfurledMediaItem extends Part
{
    /** This image is animated. */
    public const int FLAG_IS_ANIMATED = 1 << 0;

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'url',
        'proxy_url',
        'height',
        'width',
        'placeholder',
        'placeholder_version',
        'content_type',
        'flags',
        'attachment_id',
        'content_scan_metadata',
    ];

    /**
     * Returns the available scan result without fetching or inferring a result.
     *
     * @since 10.70.0
     */
    protected function getContentScanMetadataAttribute(): ?ContentScanMetadata
    {
        return $this->attributePartHelper('content_scan_metadata', ContentScanMetadata::class);
    }
}
