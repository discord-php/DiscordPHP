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

use Discord\Helpers\Multipart;

final class MultipartHelperTest extends DiscordTestCase
{
    public function testContentLengthMatchesByteLengthAndInvalidatesOnAdd(): void
    {
        $multipart = new Multipart([
            [
                'name' => 'payload_json',
                'content' => '{"content":"🦆 multibyte emoji"}',
                'headers' => ['Content-Type' => 'application/json'],
            ],
        ]);

        $headers1 = $multipart->getHeaders();
        $body1 = (string) $multipart;

        $this->assertSame(strlen($body1), $headers1['Content-Length']);
        $this->assertStringContainsString('🦆 multibyte emoji', $body1);

        $multipart->add([
            'name' => 'files[0]',
            'content' => "\x89PNG\r\n\x1a\n",
            'filename' => 'icon.png',
        ]);

        $headers2 = $multipart->getHeaders();
        $body2 = (string) $multipart;

        $this->assertGreaterThan($headers1['Content-Length'], $headers2['Content-Length']);
        $this->assertSame(strlen($body2), $headers2['Content-Length']);
        $this->assertStringContainsString('filename=icon.png', $body2);
    }
}
