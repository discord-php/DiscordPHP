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

namespace Discord\Parts\Channel\Message\Poll;

use Discord\Parts\Part;

use function Discord\poly_strlen;

/**
 * This is the request object used when creating a poll across the different endpoints.
 *
 * It is similar but not exactly identical to the main poll object.
 * The main difference is that the request has duration which eventually becomes expiry.
 *
 * @link https://docs.discord.com/developers/resources/poll#poll-create-request-object-poll-create-request-object-structure
 *
 * @since 10.0.0
 *
 * @property PollMedia    $question          The question of the poll. Only text is supported.
 * @property PollAnswer[] $answers           Each of the answers available in the poll, up to 10.
 * @property int|null     $duration          Number of hours the poll should be open for, up to 32 days. Defaults to 24.
 * @property bool|null    $allow_multiselect Whether a user can select multiple answers. Defaults to false.
 * @property int|null     $layout_type       The layout type of the poll. Defaults to... DEFAULT!
 */
class PollCreateRequest extends Part
{
    /** The, uhm, default layout type. */
    public const int LAYOUT_DEFAULT = 1;

    /**
     * @inheritdoc
     */
    #[\Override]
    protected $fillable = [
        'question',
        'answers',
        'duration',
        'allow_multiselect',
        'layout_type',
    ];

    /**
     * Set the question attribute.
     *
     * @param PollMedia|string $question The question of the poll.
     *
     * @throws \LengthException
     *
     * @return self
     */
    public function setQuestion(PollMedia|string $question): self
    {
        $question = $question instanceof PollMedia
            ? $question
            : new PollMedia($this->discord, [
                'text' => $question,
            ]);

        if (poly_strlen($question->text) > 300) {
            throw new \LengthException('Question must be maximum 300 characters.');
        }

        $this->attributes['question'] = $question;

        return $this;
    }

    /**
     * Set the answers attribute.
     *
     * @param PollAnswer[] $answers Each of the answers available in the poll.
     *
     * @return self
     */
    public function setAnswers(array $answers): self
    {
        foreach ($answers as $answer) {
            $this->addAnswer($answer);
        }

        return $this;
    }

    /**
     * Add an answer to the poll.
     *
     * @param PollAnswer|PollMedia|array|string $answer
     *
     * @throws \OutOfRangeException
     * @throws \LengthException
     *
     * @return self
     */
    public function addAnswer(PollAnswer|PollMedia|array|string $answer): self
    {
        if (count($this->answers ?? []) >= 10) {
            throw new \OutOfRangeException('Polls can only have up to 10 answers.');
        }

        if ($answer instanceof PollAnswer) {
            $this->attributes['answers'][] = $answer;

            return $this;
        }

        if (! $answer instanceof PollMedia) {
            $text = is_string($answer)
                ? $answer
                : $answer['text'];

            $emoji = $answer['emoji'] ?? null;

            $answer = (new PollMedia($this->discord))
                ->setText($text)
                ->setEmoji($emoji);
        }

        if (poly_strlen($answer->text) > 55) {
            throw new \LengthException('Answer must be maximum 55 characters.');
        }

        $this->attributes['answers'][] = new PollAnswer($this->discord, [
            'poll_media' => $answer,
        ]);

        return $this;
    }

    /**
     * Set the duration of the poll.
     *
     * @param int|null $duration Number of hours the poll should be open for, up to 32 days. Defaults to 24.
     *
     * @throws \OutOfRangeException
     *
     * @return self
     */
    public function setDuration(?int $duration = null): self
    {
        if (isset($duration)) {
            if ($duration < 1 || $duration > 32 * 24) {
                throw new \OutOfRangeException('Duration must be between 1 hour and 32 days.');
            }
        }

        $this->attributes['duration'] = $duration;

        return $this;
    }

    /**
     * Determine whether a user can select multiple answers.
     *
     * @param bool|null $multiselect Whether a user can select multiple answers. Defaults to false.
     *
     * @return self
     */
    public function setAllowMultiselect(?bool $multiselect = null): self
    {
        $this->attributes['allow_multiselect'] = $multiselect;

        return $this;
    }

    /**
     * Set the layout type of the poll.
     *
     * @param int|null $type The layout type of the poll.
     *
     * @return self
     */
    protected function setLayoutType(?int $type = null): self
    {
        $this->attributes['layout_type'] = $type;

        return $this;
    }
}
