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

use Discord\OAuth2\DeviceAuthorization;

final class DeviceAuthorizationTest extends DiscordTestCase
{
    public function testItIsBuiltFromTheDeviceAuthorizationResponse()
    {
        $device = DeviceAuthorization::fromResponse((object) [
            'device_code' => 'device', 'user_code' => 'ABCD-EFGH',
            'verification_uri' => 'https://discord.com/activate',
            'expires_in' => 300,
        ], 1000);

        $this->assertSame('device', $device->device_code);
        $this->assertSame('ABCD-EFGH', $device->user_code);
        $this->assertNull($device->verification_uri_complete);
        $this->assertSame(1300, $device->expires_at);
        $this->assertSame(DeviceAuthorization::DEFAULT_INTERVAL, $device->interval);
        $this->assertFalse($device->isExpired(1299));
        $this->assertTrue($device->isExpired(1300));
    }

    public function testAResponseWithoutADeviceCodeIsRefused()
    {
        $this->expectException(\InvalidArgumentException::class);

        DeviceAuthorization::fromResponse(['user_code' => 'ABCD', 'verification_uri' => 'https://discord.com/activate']);
    }

    public function testTheDeviceCodeIsNeverDumped()
    {
        $device = new DeviceAuthorization('secret-device-code', 'ABCD', 'https://discord.com/activate', null, 0);

        $this->assertStringNotContainsString('secret-device-code', print_r($device, true));
    }
}
