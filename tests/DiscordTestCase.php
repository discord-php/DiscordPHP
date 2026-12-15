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

use PHPUnit\Framework\TestCase;

use function React\Promise\set_rejection_handler;

/**
 * The base of the suite. Every test runs offline: Discord's behaviour is not under test here, only
 * the shape of what it sends (tests/Fixtures) and DiscordPHP's own logic.
 */
class DiscordTestCase extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        // The clients the tests build send requests of their own, such as for the gateway, and
        // nothing waits on those. React calls the rejection handler once and then unsets it, so
        // this one sets itself again each time.
        $ignore = static function (\Throwable $e) use (&$ignore): void {
            set_rejection_handler($ignore);
        };
        set_rejection_handler($ignore);
    }
}
