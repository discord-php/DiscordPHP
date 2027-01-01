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

namespace Discord\Voice;

use Discord\Parts\Part;

/**
 * Represents the ready data.
 *
 * @link https://docs.discord.com/developers/topics/voice-connections#establishing-a-voice-websocket-connection-example-voice-ready-payload
 *
 * @since 10.41.0
 *
 * @property array    $streams     The streams information.
 * @property int      $ssrc        The SSRC identifier.
 * @property int      $port        The port number.
 * @property string[] $modes       The supported encryption modes.
 * @property string   $ip          The IP address.
 * @property string[] $experiments The list of experiments.
 *
 * @property-read string|null $type        The type of the first stream.
 * @property-read int|null    $stream_ssrc The SSRC of the first stream.
 * @property-read int|null    $audio_ssrc  The connection's own (audio) SSRC, from the top level of the payload.
 * @property-read int|null    $rtx_ssrc    The RTX SSRC of the first stream.
 * @property-read string|null $rid         The RID of the first stream.
 * @property-read int|null    $quality     The quality of the first stream.
 * @property-read bool|null   $active      Whether the first stream is active.
 *
 * `$ssrc` reads the first stream's SSRC, as it always has, and the top-level SSRC only when
 * Discord sent no streams. Use `$audio_ssrc` for the connection's own SSRC and `$stream_ssrc`
 * for the first stream's.
 */
class Ready extends Part
{
    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'streams',
        'ssrc',
        'port',
        'modes',
        'ip',
        'experiments',
    ];

    /**
     * Get the type of the stream.
     *
     * @return string|null The type of the first stream, or null when Discord sent no streams.
     */
    public function getTypeAttribute(): ?string
    {
        return $this->getFirstStream()['type'] ?? null;
    }

    /**
     * Get the SSRC of the first stream, as before, or the top-level SSRC when Discord sent no streams.
     *
     * The connection's own (audio) SSRC is `$audio_ssrc`.
     *
     * @return int|null The SSRC.
     */
    public function getSsrcAttribute(): ?int
    {
        return $this->getFirstStream()['ssrc'] ?? $this->attributes['ssrc'] ?? null;
    }

    /**
     * Get the connection's own (audio) SSRC, from the top level of the payload.
     *
     * @return int|null The audio SSRC.
     *
     * @since 10.79.0
     */
    public function getAudioSsrcAttribute(): ?int
    {
        return $this->attributes['ssrc'] ?? null;
    }

    /**
     * Get the SSRC of the first stream.
     *
     * @return int|null The SSRC of the first stream, or null when Discord sent no streams.
     *
     * @since 10.79.0
     */
    public function getStreamSsrcAttribute(): ?int
    {
        return $this->getFirstStream()['ssrc'] ?? null;
    }

    /**
     * Get the RTX SSRC of the stream.
     *
     * @return int|null The RTX SSRC of the first stream, or null when Discord sent no streams.
     */
    public function getRtxSsrcAttribute(): ?int
    {
        return $this->getFirstStream()['rtx_ssrc'] ?? null;
    }

    /**
     * Get the RID of the stream.
     *
     * @return string|null The RID of the first stream, or null when Discord sent no streams.
     */
    public function getRidAttribute(): ?string
    {
        return $this->getFirstStream()['rid'] ?? null;
    }

    /**
     * Get the quality of the stream.
     *
     * @return int|null The quality of the first stream, or null when Discord sent no streams.
     */
    public function getQualityAttribute(): ?int
    {
        return $this->getFirstStream()['quality'] ?? null;
    }

    /**
     * Get whether the stream is active.
     *
     * @return bool|null Whether the first stream is active, or null when Discord sent no streams.
     */
    public function getActiveAttribute(): ?bool
    {
        return $this->getFirstStream()['active'] ?? null;
    }

    /**
     * The first stream, as an array whether the payload was decoded to arrays or objects.
     *
     * @return array<string, mixed>
     *
     * @since 10.79.0
     */
    protected function getFirstStream(): array
    {
        return (array) ($this->attributes['streams'][0] ?? []);
    }
}
