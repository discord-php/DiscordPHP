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

use Discord\Parts\Guild\Guild;
use Discord\Repository\Guild\MemberRepository;

/**
 * hasAttribute() tells a missing attribute from one explicitly set to null, and
 * child repositories are lazy ghosts that behave exactly like eager ones.
 */
final class PartObjectModelTest extends DiscordTestCase
{
    public function testHasAttributeDistinguishesMissingFromNull(): void
    {
        $guild = new Guild(getOfflineDiscord(), ['id' => '1', 'icon' => null]);

        $this->assertTrue($guild->hasAttribute('icon'));
        $this->assertFalse(isset($guild->icon));
        $this->assertFalse($guild->hasAttribute('banner'));
        $this->assertFalse(isset($guild->banner));
    }

    public function testChildRepositoriesAreLazyGhosts(): void
    {
        $discord = getOfflineDiscord();
        $guild = new Guild($discord, ['id' => '123']);

        $members = $guild->members;
        $reflection = new ReflectionClass($members);

        $this->assertInstanceOf(MemberRepository::class, $members);
        $this->assertSame($members, $guild->members, 'cached per part');
        $this->assertTrue($reflection->isUninitializedLazyObject($members));

        $this->assertSame(0, $members->count());
        $this->assertFalse($reflection->isUninitializedLazyObject($members));
        $this->assertSame('123', new ReflectionProperty($members, 'vars')->getValue($members)['guild_id']);
    }

    public function testLazyRepositoriesCanBeDisabled(): void
    {
        $discord = getOfflineDiscord();
        $discord->getFactory()->lazyRepositories = false;
        $guild = new Guild($discord, ['id' => '123']);

        $this->assertFalse(new ReflectionClass($guild->roles)->isUninitializedLazyObject($guild->roles));
    }
}
