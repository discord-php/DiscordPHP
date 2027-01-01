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

namespace Discord\WebSockets\Events;

use Discord\Helpers\ExCollectionInterface;
use Discord\WebSockets\Event;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Guild\Sticker;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#guild-stickers-update
 *
 * @since 7.0.0
 */
class GuildStickersUpdate extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        /** @var ExCollectionInterface<Sticker> $oldStickers */
        $oldStickers = $this->discord->getCollectionClass()::for(Sticker::class);
        /** @var ExCollectionInterface<Sticker> $stickerParts */
        $stickerParts = $this->discord->getCollectionClass()::for(Sticker::class);

        /** @var ?Guild */
        if ($guild = yield $this->discord->guilds->cacheGet($data->guild_id)) {
            $oldStickers->merge($guild->stickers);
            $guild->stickers->clear();
        }

        foreach ($data->stickers as &$sticker) {
            if (isset($sticker->user)) {
                // User caching from sticker uploader
                $this->cacheUser($sticker->user);
            } elseif ($oldSticker = $oldStickers->offsetGet($sticker->id)) {
                if ($uploader = $oldSticker->user) {
                    $sticker->user = (object) $uploader->getRawAttributes();
                }
            }
            $stickerParts->pushItem($this->factory->part(Sticker::class, (array) $sticker, true));
        }

        if (isset($guild)) {
            yield $guild->stickers->cache->setMultiple($stickerParts->jsonSerialize());
        }

        return [$stickerParts, $oldStickers];
    }
}
