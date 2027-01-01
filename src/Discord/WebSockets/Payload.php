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

namespace Discord\WebSockets;

use JsonSerializable;

/**
 * Represents a Gateway event payload.
 *
 * Gateway event payloads have a common structure, but the contents of the associated data (d) varies between the different events.
 *
 * @link https://docs.discord.com/developers/topics/gateway#payloads-gateway-payload-structure
 *
 * @property int         $op Gateway opcode, which indicates the payload type.
 * @property mixed|null  $d  Event data.
 * @property int|null    $s  Sequence number of event used for resuming sessions and heartbeating.
 * @property string|null $t  Event name.
 */
class Payload implements JsonSerializable
{
    /** @var int */
    public $op;

    /** @var mixed|null */
    public $d;

    /** @var int|null */
    public $s;

    /** @var string|null */
    public $t;

    /**
     * @param int         $op Gateway opcode.
     * @param mixed       $d  Event data / payload.
     * @param int|null    $s  Sequence number (dispatch only).
     * @param string|null $t  Event name (dispatch only).
     */
    public function __construct(int $op, #[\SensitiveParameter] $d = null, ?int $s = null, ?string $t = null)
    {
        $this->op = $op;
        $this->d = $d;
        $this->s = $s;
        $this->t = $t;
    }

    /**
     * Convenience factory; see {@see __construct()} for the parameters.
     */
    public static function new(int $op, #[\SensitiveParameter] $d = null, ?int $s = null, ?string $t = null): self
    {
        return new self($op, $d, $s, $t);
    }

    /**
     * Builds a payload from a decoded gateway frame array (`op`, `d`, `s`, `t`).
     *
     * @param array $data
     */
    public static function fromArray(array $data): self
    {
        $op = $data['op'] ?? 0;
        $d = $data['d'] ?? null;
        $s = $data['s'] ?? null;
        $t = $data['t'] ?? null;

        return new self($op, $d, $s, $t);
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        $data['op'] = $this->op;
        $data['d'] = $this->d ?? [];
        if (isset($this->s)) {
            $data['s'] = $this->s;
        }
        if (isset($this->t)) {
            $data['t'] = $this->t;
        }

        return $data;
    }

    /**
     * Debug representation: the serialised payload with large `d` bodies summarised.
     *
     * @return array
     */
    public function __debugInfo()
    {
        $array = $this->jsonSerialize();

        if (isset($array['d'])) {
            is_array($array['d'])
                ? (isset($array['d']['token'])
                    ? $array['d']['token'] = '*****'
                    : null)
                : (isset($array['d']->token)
                    ? $array['d']->token = '*****'
                    : null);
        }

        return $array;
    }
}
