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

/**
 * A File is a top-level component that allows you to display an uploaded file as an attachment to the message and reference it in the component. Each file component can only display 1 attached file, but you can upload multiple files and add them to different file components within your payload.
 *
 * Files are only available in messages.
 *
 * @link https://docs.discord.com/developers/components/reference#text-display
 *
 * @since 10.11.0
 *
 * @property int               $type    13 for file component.
 * @property string|null       $id      Optional identifier for component.
 * @property UnfurledMediaItem $file    Unfurled media item, supports only attachment://<filename> syntax.
 * @property bool|null         $spoiler Whether the media should be a spoiler (blurred out). Defaults to false.
 * @property string|null       $name    Name of the file. This field is ignored and provided by the API as part of the response.
 * @property int|null          $size    Size of the file in bytes. This field is ignored and provided by the API as part of the response.
 */
class File extends Content
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'type',
        'id',
        'file',
        'spoiler',
        'name',
        'size',
    ];

    /**
     * Gets the `file` attribute.
     *
     * @return UnfurledMediaItem
     */
    protected function getFileAttribute(): UnfurledMediaItem
    {
        return $this->attributePartHelper('file', UnfurledMediaItem::class, true);
    }
}
