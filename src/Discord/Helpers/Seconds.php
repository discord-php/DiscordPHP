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

namespace Discord\Helpers;

use Time\Duration;

/**
 * Normalises public timeout/interval arguments to float seconds for ReactPHP timers.
 *
 * Every public timeout or interval boundary accepts either a number of seconds (`int|float`)
 * or a PHP 8.6 {@see Duration}. This helper converts both to the float seconds ReactPHP expects.
 *
 * @since 11.0.0
 */
final class Seconds
{
    private function __construct()
    {
    }

    /**
     * Converts seconds or a {@see Duration} to float seconds.
     *
     * @param int|float|Duration $time Seconds, or a duration.
     *
     * @return float
     */
    public static function from(int|float|Duration $time): float
    {
        if (! $time instanceof Duration) {
            return (float) $time;
        }

        $seconds = $time->seconds + $time->nanoseconds / 1_000_000_000;

        return $time->negative ? -$seconds : $seconds;
    }

    /**
     * Like {@see from()}, but passes `null` through unchanged.
     *
     * @param int|float|Duration|null $time Seconds, a duration, or null.
     *
     * @return float|null
     */
    public static function fromNullable(int|float|Duration|null $time): ?float
    {
        return null === $time ? null : self::from($time);
    }
}
