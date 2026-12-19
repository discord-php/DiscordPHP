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

namespace Discord\OAuth2;

/**
 * A pending device authorization, for linking a Discord account on a console or another device without a browser.
 *
 * Show the player `user_code` with `verification_uri`, or `verification_uri_complete` as a link or QR code,
 * then exchange `device_code` once they approve it on another device, with
 * {@see SessionManager::waitForDeviceAuthorization()}.
 *
 * Immutable. The expiry is recorded as a timestamp when the response arrives.
 * The device code is never shown by `var_dump()` or `print_r()`.
 *
 * @link https://docs.discord.com/developers/discord-social-sdk/development-guides/account-linking-on-consoles
 * @link https://www.rfc-editor.org/rfc/rfc8628#section-3.2
 *
 * @since 10.79.0
 */
final class DeviceAuthorization
{
    /** How often to poll when Discord does not say, in seconds (RFC 8628). */
    public const DEFAULT_INTERVAL = 5;

    /**
     * @param string      $device_code               The code your backend exchanges for a token. Keep it secret.
     * @param string      $user_code                 The code the player enters on another device.
     * @param string      $verification_uri          Where the player enters `user_code`, such as `https://discord.com/activate`.
     * @param string|null $verification_uri_complete `verification_uri` with the user code already filled in.
     * @param int         $expires_at                When the codes expire, as a Unix timestamp.
     * @param int         $interval                  The least number of seconds to wait between token requests.
     */
    public function __construct(
        public readonly string $device_code,
        public readonly string $user_code,
        public readonly string $verification_uri,
        public readonly ?string $verification_uri_complete,
        public readonly int $expires_at,
        public readonly int $interval = self::DEFAULT_INTERVAL,
    ) {
    }

    /**
     * Builds a device authorization from the response of `oauth2/device/authorize`.
     *
     * @param object|array $response The decoded response.
     * @param int|null     $now      The time the response arrived, as a Unix timestamp; now if omitted.
     *
     * @throws \InvalidArgumentException The response carries no device code or user code.
     */
    public static function fromResponse(object|array $response, ?int $now = null): self
    {
        $response = (array) $response;

        foreach (['device_code', 'user_code', 'verification_uri'] as $field) {
            if (! isset($response[$field]) || '' === $response[$field]) {
                throw new \InvalidArgumentException("The response carries no {$field}.");
            }
        }

        return new self(
            (string) $response['device_code'],
            (string) $response['user_code'],
            (string) $response['verification_uri'],
            isset($response['verification_uri_complete']) ? (string) $response['verification_uri_complete'] : null,
            ($now ?? time()) + (int) ($response['expires_in'] ?? 0),
            max(1, (int) ($response['interval'] ?? self::DEFAULT_INTERVAL)),
        );
    }

    /**
     * Whether the codes have expired.
     *
     * @param int|null $now The current time, as a Unix timestamp; now if omitted.
     */
    public function isExpired(?int $now = null): bool
    {
        return ($now ?? time()) >= $this->expires_at;
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return [
            'device_code' => '*****',
            'user_code' => $this->user_code,
            'verification_uri' => $this->verification_uri,
            'verification_uri_complete' => $this->verification_uri_complete,
            'expires_at' => $this->expires_at,
            'interval' => $this->interval,
        ];
    }
}
