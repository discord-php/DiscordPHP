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

use Discord\Parts\Application\Application;
use Discord\Parts\Guild\Guild;
use Discord\Parts\Guild\Member\Member;
use Discord\Parts\Guild\Role\Role;
use Discord\Parts\Guild\ScheduledEvent\ScheduledEvent;
use Discord\Parts\User\User;
use PHPUnit\Framework\TestCase;

/**
 * @see https://docs.discord.com/developers/reference#image-formatting-image-formats
 */
final class CdnImageFormatTest extends TestCase
{
    public function testUserAvatarCanBeRequestedAsAvif(): void
    {
        $user = getMockDiscord()->getFactory()->part(User::class, ['id' => '1', 'avatar' => 'abc'], true);

        $this->assertSame('https://cdn.discordapp.com/avatars/1/abc.avif?size=1024', $user->getAvatarAttribute('avif'));
        $this->assertSame('https://cdn.discordapp.com/avatars/1/abc.avif?size=1024', $user->getAvatarAttribute('AVIF'));
    }

    public function testAnimatedUserAvatarAsksForAnimatedWebpOrAvif(): void
    {
        $user = getMockDiscord()->getFactory()->part(User::class, ['id' => '1', 'avatar' => 'a_abc'], true);

        $this->assertSame('https://cdn.discordapp.com/avatars/1/a_abc.avif?size=1024&animated=true', $user->getAvatarAttribute('avif'));
        $this->assertSame('https://cdn.discordapp.com/avatars/1/a_abc.webp?size=1024&animated=true', $user->getAvatarAttribute('webp'));
        $this->assertSame('https://cdn.discordapp.com/avatars/1/a_abc.gif?size=1024', $user->getAvatarAttribute());
        $this->assertSame('https://cdn.discordapp.com/avatars/1/a_abc.png?size=1024', $user->getAvatarAttribute('png'));
    }

    public function testUserBanner(): void
    {
        $user = getMockDiscord()->getFactory()->part(User::class, ['id' => '1', 'banner' => 'a_abc'], true);

        $this->assertSame('https://cdn.discordapp.com/banners/1/a_abc.avif?size=600&animated=true', $user->getBannerAttribute('avif'));
        $this->assertSame('https://cdn.discordapp.com/banners/1/a_abc.gif?size=600', $user->getBannerAttribute());
    }

    public function testMemberAvatarAndBanner(): void
    {
        $member = getMockDiscord()->getFactory()->part(Member::class, ['guild_id' => '2', 'user' => (object) ['id' => '1'], 'avatar' => 'a_abc', 'banner' => 'def'], true);

        $this->assertSame('https://cdn.discordapp.com/guilds/2/users/1/avatars/a_abc.avif?size=1024&animated=true', $member->getAvatarAttribute('avif'));

        $banner = new ReflectionMethod(Member::class, 'getBannerAttribute');
        $this->assertSame('https://cdn.discordapp.com/guilds/2/users/1/banners/def.avif?size=1024', $banner->invoke($member, 'avif'));
    }

    public function testGuildIconAndSplash(): void
    {
        $guild = getMockDiscord()->getFactory()->part(Guild::class, ['id' => '2', 'icon' => 'a_abc', 'splash' => 'def'], true);

        $this->assertSame('https://cdn.discordapp.com/icons/2/a_abc.avif?size=1024&animated=true', $guild->getIconAttribute('avif'));
        $this->assertSame('https://cdn.discordapp.com/icons/2/a_abc.gif?size=1024', $guild->getIconAttribute());
        $this->assertSame('https://cdn.discordapp.com/splashes/2/def.avif?size=2048', $guild->getSplashAttribute('avif'));
    }

    public function testStaticOnlyImagesAcceptAvif(): void
    {
        $factory = getMockDiscord()->getFactory();

        $role = $factory->part(Role::class, ['id' => '3', 'icon' => 'abc'], true);
        $this->assertSame('https://cdn.discordapp.com/role-icons/3/abc.avif?size=64', $role->getIconAttribute('avif'));

        $event = $factory->part(ScheduledEvent::class, ['id' => '4', 'image' => 'abc'], true);
        $this->assertSame('https://cdn.discordapp.com/guild-events/4/abc.avif?size=1024', $event->getImageAttribute('avif'));

        $application = $factory->part(Application::class, ['id' => '5', 'icon' => 'abc', 'cover_image' => 'def'], true);
        $this->assertSame('https://cdn.discordapp.com/app-icons/5/abc.avif?size=1024', $application->getIconAttribute('avif'));
        $this->assertSame('https://cdn.discordapp.com/app-icons/5/def.avif?size=1024', $application->getCoverImageAttribute('avif'));
    }
}
