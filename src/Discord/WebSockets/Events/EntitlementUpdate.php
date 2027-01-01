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

use Discord\Parts\Application\Entitlement;
use Discord\WebSockets\Event;

/**
 * @link https://docs.discord.com/developers/events/gateway-events#entitlement-update
 *
 * @since 10.15.0
 */
class EntitlementUpdate extends Event
{
    /**
     * @inheritDoc
     */
    #[\Override]
    public function handle($data)
    {
        $oldEntitlement = null;

        /** @var Entitlement */
        $entitlementPart = $this->factory->part(Entitlement::class, (array) $data, true);

        if ($oldEntitlement = yield $this->discord->application->entitlements->cacheGet($data->id)) {
            // Swap
            $entitlementPart = $oldEntitlement;
            $oldEntitlement = clone $oldEntitlement;

            $entitlementPart->fill((array) $data);
        }

        $this->discord->application->entitlements->set($data->id, $entitlementPart);

        return [$entitlementPart, $oldEntitlement];
    }
}
