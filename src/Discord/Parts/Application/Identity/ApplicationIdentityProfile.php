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

namespace Discord\Parts\Application\Identity;

use Discord\Parts\Part;

/**
 * The game stats an application publishes for a user's external identity, shown in game stats widgets.
 *
 * @since 10.59.0
 *
 * @link https://docs.discord.com/developers/resources/application-identity-profile#application-identity-profile-object
 *
 * @property ?string|null     $username The user's username in the external system.
 * @property ?array|null      $metadata Arbitrary game-defined data; not consumed by Discord.
 * @property ProfileData|null $data     The profile data: `primary` pre-configured stats and `dynamic` custom fields.
 */
class ApplicationIdentityProfile extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'username',
        'metadata',
        'data',
    ];

    /**
     * Returns typed stats without changing the raw response attributes.
     *
     * @return ProfileData|null
     */
    protected function getDataAttribute(): ?ProfileData
    {
        if (($this->attributes['data'] ?? null) === null) {
            return null;
        }

        return $this->attributes['data'] instanceof ProfileData
            ? $this->attributes['data']
            : $this->createOf(ProfileData::class, $this->attributes['data']);
    }

    /**
     * Preserve response serialization, including unknown nested fields.
     *
     * @return array
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        $attributes = parent::jsonSerialize();
        $attributes['data'] = $this->attributes['data'] ?? null;

        return $attributes;
    }
}
