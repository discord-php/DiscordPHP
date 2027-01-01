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

namespace Discord\Parts\Invite;

use Carbon\Carbon;
use Discord\Parts\Part;

/**
 * Represents the status of an invite target users job.
 *
 * @link https://docs.discord.com/developers/resources/invite#get-target-users-job-status
 *
 * @since 10.46.0
 *
 * @property int     $status
 * @property int     $total_users
 * @property int     $processed_users
 * @property Carbon  $created_at
 * @property ?Carbon $completed_at
 * @property ?string $error_message
 */
class InviteJobStatus extends Part
{
    /** The default value. */
    public const int UNSPECIFIED = 0;
    /** The job is still being processed. */
    public const int PROCESSING = 1;
    /** The job has been completed successfully. */
    public const int COMPLETED = 2;
    /** The job has failed, see `error_message` field for more details. */
    public const int FAILED = 3;

    /**
     * @inheritDoc
     */
    #[\Override]
    protected $fillable = [
        'status',
        'total_users',
        'processed_users',
        'created_at',
        'completed_at',
        'error_message',
    ];

    /**
     * Returns the created at attribute.
     *
     * @return Carbon The time that the invite was created.
     *
     * @throws \Exception
     */
    protected function getCreatedAtAttribute(): Carbon
    {
        return $this->attributeCarbonHelper('created_at');
    }

    /**
     * Returns the completed at attribute.
     *
     * @return Carbon|null The time that the invite was completed.
     *
     * @throws \Exception
     */
    protected function getCompletedAtAttribute(): ?Carbon
    {
        return $this->attributeCarbonHelper('completed_at');
    }
}
