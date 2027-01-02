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

namespace Discord;

use ArrayIterator;
use Discord\Parts\Channel\Channel;
use Discord\Parts\Channel\Message\Message;
use Discord\Parts\Guild\Role\Role;
use Discord\Parts\Part;
use Discord\Parts\Channel\Thread\Thread;
use Discord\Parts\Guild\Member\Member;
use Discord\Parts\User\User;
use React\EventLoop\Loop;
use React\EventLoop\LoopInterface;
use React\Promise\Deferred;
use React\Promise\Promise;
use React\Promise\PromiseInterface;
use Symfony\Component\OptionsResolver\Options;

use function React\Promise\resolve;

/**
 * The HTML Color Table.
 *
 * @var array HTML Color Table.
 *
 * @since 5.0.12
 */
const COLORTABLE = [
    'indianred' => 0xcd5c5c, 'lightcoral' => 0xf08080, 'salmon' => 0xfa8072, 'darksalmon' => 0xe9967a,
    'lightsalmon' => 0xffa07a, 'crimson' => 0xdc143c, 'red' => 0xff0000, 'firebrick' => 0xb22222,
    'darkred' => 0x8b0000, 'pink' => 0xffc0cb, 'lightpink' => 0xffb6c1, 'hotpink' => 0xff69b4,
    'deeppink' => 0xff1493, 'mediumvioletred' => 0xc71585, 'palevioletred' => 0xdb7093,
    'coral' => 0xff7f50, 'tomato' => 0xff6347, 'orangered' => 0xff4500,
    'darkorange' => 0xff8c00, 'orange' => 0xffa500, 'gold' => 0xffd700, 'yellow' => 0xffff00,
    'lightyellow' => 0xffffe0, 'lemonchiffon' => 0xfffacd, 'lightgoldenrodyellow' => 0xfafad2,
    'papayawhip' => 0xffefd5, 'moccasin' => 0xffe4b5, 'peachpuff' => 0xffdab9, 'palegoldenrod' => 0xeee8aa,
    'khaki' => 0xf0e68c, 'darkkhaki' => 0xbdb76b, 'lavender' => 0xe6e6fa, 'thistle' => 0xd8bfd8,
    'plum' => 0xdda0dd, 'violet' => 0xee82ee, 'orchid' => 0xda70d6, 'fuchsia' => 0xff00ff,
    'magenta' => 0xff00ff, 'mediumorchid' => 0xba55d3, 'mediumpurple' => 0x9370db, 'rebeccapurple' => 0x663399,
    'blueviolet' => 0x8a2be2, 'darkviolet' => 0x9400d3, 'darkorchid' => 0x9932cc, 'darkmagenta' => 0x8b008b,
    'purple' => 0x800080, 'indigo' => 0x4b0082, 'slateblue' => 0x6a5acd, 'darkslateblue' => 0x483d8b,
    'mediumslateblue' => 0x7b68ee, 'greenyellow' => 0xadff2f, 'chartreuse' => 0x7fff00, 'lawngreen' => 0x7cfc00,
    'lime' => 0x00ff00, 'limegreen' => 0x32cd32, 'palegreen' => 0x98fb98, 'lightgreen' => 0x90ee90,
    'mediumspringgreen' => 0x00fa9a, 'springgreen' => 0x00ff7f, 'mediumseagreen' => 0x3cb371,
    'seagreen' => 0x2e8b57, 'forestgreen' => 0x228b22, 'green' => 0x008000, 'darkgreen' => 0x006400,
    'yellowgreen' => 0x9acd32, 'olivedrab' => 0x6b8e23, 'olive' => 0x808000, 'darkolivegreen' => 0x556b2f,
    'mediumaquamarine' => 0x66cdaa, 'darkseagreen' => 0x8fbc8b, 'lightseagreen' => 0x20b2aa,
    'darkcyan' => 0x008b8b, 'teal' => 0x008080, 'aqua' => 0x00ffff, 'cyan' => 0x00ffff, 'lightcyan' => 0xe0ffff,
    'paleturquoise' => 0xafeeee, 'aquamarine' => 0x7fffd4, 'turquoise' => 0x40e0d0, 'mediumturquoise' => 0x48d1cc,
    'darkturquoise' => 0x00ced1, 'cadetblue' => 0x5f9ea0, 'steelblue' => 0x4682b4, 'lightsteelblue' => 0xb0c4de,
    'powderblue' => 0xb0e0e6, 'lightblue' => 0xadd8e6, 'skyblue' => 0x87ceeb, 'lightskyblue' => 0x87cefa,
    'deepskyblue' => 0x00bfff, 'dodgerblue' => 0x1e90ff, 'cornflowerblue' => 0x6495ed,
    'royalblue' => 0x4169e1, 'blue' => 0x0000ff, 'mediumblue' => 0x0000cd,
    'darkblue' => 0x00008b, 'navy' => 0x000080, 'midnightblue' => 0x191970, 'cornsilk' => 0xfff8dc,
    'blanchedalmond' => 0xffebcd, 'bisque' => 0xffe4c4, 'navajowhite' => 0xffdead, 'wheat' => 0xf5deb3,
    'burlywood' => 0xdeb887, 'tan' => 0xd2b48c, 'rosybrown' => 0xbc8f8f, 'sandybrown' => 0xf4a460,
    'goldenrod' => 0xdaa520, 'darkgoldenrod' => 0xb8860b, 'peru' => 0xcd853f, 'chocolate' => 0xd2691e,
    'saddlebrown' => 0x8b4513, 'sienna' => 0xa0522d, 'brown' => 0xa52a2a, 'maroon' => 0x800000,
    'white' => 0xffffff, 'snow' => 0xfffafa, 'honeydew' => 0xf0fff0, 'mintcream' => 0xf5fffa, 'azure' => 0xf0ffff,
    'aliceblue' => 0xf0f8ff, 'ghostwhite' => 0xf8f8ff, 'whitesmoke' => 0xf5f5f5, 'seashell' => 0xfff5ee,
    'beige' => 0xf5f5dc, 'oldlace' => 0xfdf5e6, 'floralwhite' => 0xfffaf0, 'ivory' => 0xfffff0,
    'antiquewhite' => 0xfaebd7, 'linen' => 0xfaf0e6, 'lavenderblush' => 0xfff0f5, 'mistyrose' => 0xffe4e1,
    'gainsboro' => 0xdcdcdc, 'lightgray' => 0xd3d3d3, 'silver' => 0xc0c0c0, 'darkgray' => 0xa9a9a9,
    'gray' => 0x808080, 'dimgray' => 0x696969, 'lightslategray' => 0x778899, 'slategray' => 0x708090,
    'darkslategray' => 0x2f4f4f, 'black' => 0x000000,
];

/**
 * Checks to see if a part has been mentioned.
 *
 * @param Part|string $part    The part or mention to look for.
 * @param Message     $message The message to check.
 *
 * @return bool Whether the part was mentioned.
 *
 * @since 4.0.0
 */
function mentioned(Part|string $part, Message $message): bool
{
    return match (true) {
        $part instanceof User, $part instanceof Member => $message->mentions->has($part->id),
        $part instanceof Role => $message->mention_roles->has($part->id),
        $part instanceof Channel || $part instanceof Thread => str_contains($message->content, "<#{$part->id}>"),
        default => false,
    };
}

/**
 * Get int value for color.
 *
 * @param int|string $color The color's int, hexcode or htmlname.
 *
 * @return int color
 *
 * @since 5.0.12
 */
function getColor(int|string $color = 0): int
{
    if (is_int($color)) {
        return $color;
    }

    if ($color === '') {
        return 0;
    }

    if (ctype_alpha($color)) {
        return COLORTABLE[strtolower($color)] ?? 0;
    }

    $hex = $color;
    if ($hex[0] === '#') {
        $hex = substr($hex, 1);
    } elseif ($hex[0] === '0' && isset($hex[1]) && ($hex[1] === 'x' || $hex[1] === 'X')) {
        $hex = substr($hex, 2);
    }

    if (strlen($hex) === 6 && ctype_xdigit($hex)) {
        return hexdec($hex);
    }

    return 0;
}

/**
 * Checks if a string contains an array of phrases.
 *
 * @param string $string  The string to check.
 * @param array  $matches Array containing one or more phrases to match.
 *
 * @return bool
 *
 * @since 5.0.12
 */
function contains(string $string, array $matches): bool
{
    foreach ($matches as $match) {
        if (str_contains($string, $match)) {
            return true;
        }
    }

    return false;
}

/**
 * Converts a string to studlyCase.
 *
 * @param string $string The string to convert.
 *
 * @return string
 *
 * @since 5.0.12
 */
function studly(string $string): string
{
    return implode('', array_map('ucfirst', array_map('strtolower', preg_split('/[^a-z0-9]+/i', $string))));
}

/**
 * Polyfill to check if mbstring is installed.
 *
 * @param string $str
 *
 * @return int
 *
 * @since 5.0.12
 */
function poly_strlen(string $str, ?string $encoding = null): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($str, $encoding)
        : strlen($str);
}

/**
 * Converts a file to base64 representation.
 *
 * @param string $filepath
 *
 * @return string
 *
 * @since 5.1.0
 */
function imageToBase64(string $filepath): string
{
    if (! file_exists($filepath)) {
        throw new \InvalidArgumentException('The given filepath does not exist.');
    }

    $mimetype = \mime_content_type($filepath);
    static $allowed = ['image/jpeg', 'image/png', 'image/gif'];

    if (! in_array($mimetype, $allowed)) {
        throw new \InvalidArgumentException('The given filepath is not one of jpeg, png or gif.');
    }

    $contents = file_get_contents($filepath);

    return "data:{$mimetype};base64,".base64_encode($contents);
}

/**
 * Takes a snowflake and calculates the time that the snowflake was generated.
 *
 * @param string|float $snowflake
 *
 * @return ?float
 *
 * @since 5.1.1
 */
function getSnowflakeTimestamp(string $snowflake)
{
    if (\PHP_INT_SIZE === 4) { //x86
        $binary = \str_pad(\base_convert($snowflake, 10, 2), 64, '0', \STR_PAD_LEFT);
        $time = \base_convert(\substr($binary, 0, 42), 2, 10);
        $timestamp = (float) ((((int) \substr($time, 0, -3)) + 1420070400).'.'.\substr($time, -3));
        $workerID = (int) \base_convert(\substr($binary, 42, 5), 2, 10);
        $processID = (int) \base_convert(\substr($binary, 47, 5), 2, 10);
        $increment = (int) \base_convert(\substr($binary, 52, 12), 2, 10);
    } else { //x64
        $snowflake = (int) $snowflake;
        $time = (string) ($snowflake >> 22);
        $timestamp = (float) ((((int) \substr($time, 0, -3)) + 1420070400).'.'.\substr($time, -3));
        $workerID = ($snowflake & 0x3E0000) >> 17;
        $processID = ($snowflake & 0x1F000) >> 12;
        $increment = ($snowflake & 0xFFF);
    }
    if ($timestamp < 1420070400 || $workerID < 0 || $workerID >= 32 || $processID < 0 || $processID >= 32 || $increment < 0 || $increment >= 4096) {
        return null;
    }

    return $timestamp;
}

/**
 * For use with the Symfony options resolver.
 * For an option that takes a snowflake or part, returns the snowflake or the value of `id_field` on the part.
 *
 * @param string $id_field
 *
 * @return \Closure
 *
 * @since 6.0.0
 *
 * @internal
 */
function normalizePartId(string $id_field = 'id'): \Closure
{
    return static fn (Options $options, $part) => $part instanceof Part
        ? $part->{$id_field}
        : $part;
}

/**
 * Escape various Discord formatting and markdown into a plain text:
 * _Italics_, **Bold**, __Underline__, ~~Strikethrough~~, ||spoiler||
 * `Code`, ```Code block```, > Quotes, >>> Block quotes
 * #Channel @User
 * A backslash will be added before each formatting symbol.
 *
 * @return string the escaped string unformatted as plain text
 *
 * @since 6.0.2
 */
function escapeMarkdown(string $text): string
{
    return addcslashes($text, '#*:>@_`|~');
}

/**
 * Run a deferred search in array.
 *
 * @param array|object   $array    Traversable, use $collection->getIterator() if searching in Collection
 * @param callable       $callback The filter function to run
 * @param ?LoopInterface $loop     Loop interface, use $discord->getLoop()
 *
 * @return Promise
 *
 * @since 10.0.0 Handle `$canceller` internally, use `cancel()` from the returned promise.
 * @since 7.1.0
 */
function deferFind($array, callable $callback, $loop = null): PromiseInterface
{
    $cancelled = false;
    $deferred = new Deferred(function () use (&$cancelled) {
        $cancelled = true;
    });
    $iterator = new ArrayIterator($array);

    $loop ??= Loop::get();

    $loop->addPeriodicTimer(0.001, function ($timer) use ($loop, $deferred, $iterator, $callback, &$cancelled) {
        if ($cancelled) {
            $loop->cancelTimer($timer);
            $deferred->reject(new \RuntimeException('deferFind() cancelled'));

            return;
        }

        if (! $iterator->valid()) {
            $loop->cancelTimer($timer);
            $deferred->resolve(null);

            return;
        }

        $current = $iterator->current();
        if ($callback($current)) {
            $loop->cancelTimer($timer);
            $deferred->resolve($current);

            return;
        }

        $iterator->next();
    });

    return $deferred->promise();
}

/**
 * Attempts to return a resolved value from a synchronous promise.
 * Like await() but only for resolvable blocking promise without touching the loop.
 *
 * @param PromiseInterface $promiseInterface The synchronous promise.
 *
 * @return mixed null if failed to return.
 *
 * @see \React\Async\await() for asynchronous promise.
 *
 * @since 10.0.0
 */
function nowait(PromiseInterface $promiseInterface)
{
    $resolved = null;

    $promiseInterface->then(static function ($value) use (&$resolved) {
        return $resolved = $value;
    });

    return $resolved;
}

/**
 * Converts a generator to a promise, allowing for easier asynchronous code.
 *
 * @param \Generator $generator The generator to convert.
 *
 * @return PromiseInterface A promise that resolves when the generator is complete.
 *
 * @since 10.49.0
 */
function promiseFromGenerator(\Generator $generator): PromiseInterface
{
    try {
        $generator->rewind();
    } catch (\Throwable $e) {
        return \React\Promise\reject($e);
    }

    if (! $generator->valid()) {
        try {
            return resolve($generator->getReturn());
        } catch (\Throwable $e) {
            return \React\Promise\reject($e);
        }
    }

    return new Promise(static function ($resolve, $reject) use ($generator): void {
        promiseFromGeneratorYield($generator, $resolve, $reject);
    });
}

/**
 * Internal step handler for generator -> promise conversion.
 *
 * @internal
 */
function promiseFromGeneratorStep(\Generator $generator, bool $started, $send, $resolve, $reject): void
{
    try {
        if (! $started) {
            // Only attempt to start the generator once
            $generator->rewind();
        } else {
            $generator->send($send);
        }
    } catch (\Throwable $e) {
        $reject($e);

        return;
    }

    if (! $generator->valid()) {
        try {
            $resolve($generator->getReturn());
        } catch (\Throwable $e) {
            $reject($e);
        }

        return;
    }

    promiseFromGeneratorYield($generator, $resolve, $reject);
}

/**
 * Internal continuation step after advancing a valid generator.
 *
 * @internal
 */
function promiseFromGeneratorYield(\Generator $generator, $resolve, $reject): void
{
    try {
        $yielded = $generator->current();
    } catch (\Throwable $e) {
        $reject($e);

        return;
    }

    $promise = $yielded instanceof PromiseInterface
        ? $yielded
        : resolve($yielded);

    $promise->then(
        static function ($v) use ($generator, $resolve, $reject) {
            promiseFromGeneratorStep($generator, true, $v, $resolve, $reject);
        },
        $reject
    );
}

/**
 * File namespaces that were changed in new versions are aliased.
 */
class_alias(\Discord\Repository\Channel\StageInstanceRepository::class, '\Discord\Repository\Guild\StageInstanceRepository'); // @since 10.0.0
class_alias(\Discord\Parts\Application\Command\CommandPermissions::class, '\Discord\Parts\Interactions\Command\Overwrite'); // @since 10.0.0
class_alias(\Discord\Repository\Guild\CommandPermissionsRepository::class, '\Discord\Repository\Guild\OverwriteRepository'); // @since 10.0.0

// Parts moved to follow the API routes they come from (#943): messages, their attachments, reactions and embeds.
class_alias(\Discord\Parts\Channel\Message\Attachment::class, '\Discord\Parts\Channel\Attachment'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Message::class, '\Discord\Parts\Channel\Message'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Reaction::class, '\Discord\Parts\Channel\Reaction'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\ReactionCountDetails::class, '\Discord\Parts\Channel\ReactionCountDetails'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\Author::class, '\Discord\Parts\Embed\Author'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\Embed::class, '\Discord\Parts\Embed\Embed'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\EmbedArticle::class, '\Discord\Parts\Embed\EmbedArticle'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\EmbedGifv::class, '\Discord\Parts\Embed\EmbedGifv'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\EmbedImage::class, '\Discord\Parts\Embed\EmbedImage'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\EmbedLink::class, '\Discord\Parts\Embed\EmbedLink'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\EmbedPollResult::class, '\Discord\Parts\Embed\EmbedPollResult'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\EmbedRich::class, '\Discord\Parts\Embed\EmbedRich'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\EmbedVideo::class, '\Discord\Parts\Embed\EmbedVideo'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\Field::class, '\Discord\Parts\Embed\Field'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\Footer::class, '\Discord\Parts\Embed\Footer'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\Image::class, '\Discord\Parts\Embed\Image'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\Provider::class, '\Discord\Parts\Embed\Provider'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\Thumbnail::class, '\Discord\Parts\Embed\Thumbnail'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Embed\Video::class, '\Discord\Parts\Embed\Video'); // @since 10.65.0

// Parts moved to follow the API routes they come from (#943), in a second round: polls, threads, invites, webhooks,
// stage instances, and guild and application sub-resources.
class_alias(\Discord\Parts\Channel\Thread\AnnouncementThread::class, '\Discord\Parts\Channel\AnnouncementThread'); // @since 10.65.0
class_alias(\Discord\Parts\Invite\Invite::class, '\Discord\Parts\Channel\Invite'); // @since 10.65.0
class_alias(\Discord\Parts\Invite\InviteJobStatus::class, '\Discord\Parts\Channel\InviteJobStatus'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Poll\Poll::class, '\Discord\Parts\Channel\Poll'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Poll\PollCreateRequest::class, '\Discord\Parts\Channel\Poll\Poll'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Poll\PollAnswer::class, '\Discord\Parts\Channel\Poll\PollAnswer'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Poll\PollAnswerCount::class, '\Discord\Parts\Channel\Poll\PollAnswerCount'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Poll\PollCreateRequest::class, '\Discord\Parts\Channel\Poll\PollCreateRequest'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Poll\PollMedia::class, '\Discord\Parts\Channel\Poll\PollMedia'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Message\Poll\PollResults::class, '\Discord\Parts\Channel\Poll\PollResults'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Thread\PrivateThread::class, '\Discord\Parts\Channel\PrivateThread'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Thread\PublicThread::class, '\Discord\Parts\Channel\PublicThread'); // @since 10.65.0
class_alias(\Discord\Parts\StageInstance\StageInstance::class, '\Discord\Parts\Channel\StageInstance'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Thread\ThreadMetadata::class, '\Discord\Parts\Channel\ThreadMetadata'); // @since 10.65.0
class_alias(\Discord\Parts\Webhook\Webhook::class, '\Discord\Parts\Channel\Webhook'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\Integration\Account::class, '\Discord\Parts\Guild\Account'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\Role\Colors::class, '\Discord\Parts\Guild\Colors'); // @since 10.65.0
class_alias(\Discord\Parts\Application\Command\CommandPermissions::class, '\Discord\Parts\Guild\CommandPermissions'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\ScheduledEvent\EntityMetadata::class, '\Discord\Parts\Guild\EntityMetadata'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\JoinRequest\FormFieldResponse::class, '\Discord\Parts\Guild\FormFieldResponse'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\JoinRequest\GuildJoinRequest::class, '\Discord\Parts\Guild\GuildJoinRequest'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\JoinRequest\GuildJoinRequests::class, '\Discord\Parts\Guild\GuildJoinRequests'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\Member\GuildSearch::class, '\Discord\Parts\Guild\GuildSearch'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\Integration\Integration::class, '\Discord\Parts\Guild\Integration'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\JoinRequest\MultipleChoiceFormFieldResponse::class, '\Discord\Parts\Guild\MultipleChoiceFormFieldResponse'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\NewMemberWelcome\NewMemberAction::class, '\Discord\Parts\Guild\NewMemberAction'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\Onboarding\Onboarding::class, '\Discord\Parts\Guild\Onboarding'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\Onboarding\OnboardingPrompt::class, '\Discord\Parts\Guild\OnboardingPrompt'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\Onboarding\OnboardingPromptOption::class, '\Discord\Parts\Guild\OnboardingPromptOption'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\JoinRequest\ParagraphFormFieldResponse::class, '\Discord\Parts\Guild\ParagraphFormFieldResponse'); // @since 10.65.0
class_alias(\Discord\Parts\Invite\Profile::class, '\Discord\Parts\Guild\Profile'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\ScheduledEvent\RecurrenceRule::class, '\Discord\Parts\Guild\RecurrenceRule'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\NewMemberWelcome\ResourceChannel::class, '\Discord\Parts\Guild\ResourceChannel'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\Role\Role::class, '\Discord\Parts\Guild\Role'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\Role\RoleTags::class, '\Discord\Parts\Guild\RoleTags'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\ScheduledEvent\ScheduledEvent::class, '\Discord\Parts\Guild\ScheduledEvent'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\ScheduledEvent\ScheduledEventException::class, '\Discord\Parts\Guild\ScheduledEventException'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\ScheduledEvent\ScheduledEventUser::class, '\Discord\Parts\Guild\ScheduledEventUser'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\NewMemberWelcome\ServerGuide::class, '\Discord\Parts\Guild\ServerGuide'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\JoinRequest\TermsFormFieldResponse::class, '\Discord\Parts\Guild\TermsFormFieldResponse'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\JoinRequest\TextInputFormFieldResponse::class, '\Discord\Parts\Guild\TextInputFormFieldResponse'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\WelcomeScreen\WelcomeChannel::class, '\Discord\Parts\Guild\WelcomeChannel'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\NewMemberWelcome\WelcomeMessage::class, '\Discord\Parts\Guild\WelcomeMessage'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\WelcomeScreen\WelcomeScreen::class, '\Discord\Parts\Guild\WelcomeScreen'); // @since 10.65.0
class_alias(\Discord\Parts\Application\Command\Choice::class, '\Discord\Parts\Interactions\Command\Choice'); // @since 10.65.0
class_alias(\Discord\Parts\Application\Command\Command::class, '\Discord\Parts\Interactions\Command\Command'); // @since 10.65.0
class_alias(\Discord\Parts\Application\Command\Option::class, '\Discord\Parts\Interactions\Command\Option'); // @since 10.65.0
class_alias(\Discord\Parts\Application\Command\Permission::class, '\Discord\Parts\Interactions\Command\Permission'); // @since 10.65.0
class_alias(\Discord\Parts\Application\Entitlement::class, '\Discord\Parts\Monetization\Entitlement'); // @since 10.65.0
class_alias(\Discord\Parts\Application\SKU::class, '\Discord\Parts\Monetization\SKU'); // @since 10.65.0
class_alias(\Discord\Parts\SKU\Subscription::class, '\Discord\Parts\Monetization\Subscription'); // @since 10.65.0
class_alias(\Discord\Parts\Application\ActivityInstance\ActivityInstance::class, '\Discord\Parts\OAuth\ActivityInstance'); // @since 10.65.0
class_alias(\Discord\Parts\Application\ActivityInstance\ActivityLocation::class, '\Discord\Parts\OAuth\ActivityLocation'); // @since 10.65.0
class_alias(\Discord\Parts\Application\Application::class, '\Discord\Parts\OAuth\Application'); // @since 10.65.0
class_alias(\Discord\Parts\Application\Identity\ApplicationIdentity::class, '\Discord\Parts\OAuth\ApplicationIdentity'); // @since 10.65.0
class_alias(\Discord\Parts\Application\Identity\ApplicationIdentityProfile::class, '\Discord\Parts\OAuth\ApplicationIdentityProfile'); // @since 10.65.0
class_alias(\Discord\Parts\Application\ApplicationRoleConnectionMetadata::class, '\Discord\Parts\OAuth\ApplicationRoleConnectionMetadata'); // @since 10.65.0
class_alias(\Discord\Parts\Application\InstallParams::class, '\Discord\Parts\OAuth\InstallParams'); // @since 10.65.0
class_alias(\Discord\Parts\Application\Team\Team::class, '\Discord\Parts\OAuth\Team'); // @since 10.65.0
class_alias(\Discord\Parts\Application\Team\TeamMember::class, '\Discord\Parts\OAuth\TeamMember'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Thread\Member::class, '\Discord\Parts\Thread\Member'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Thread\Thread::class, '\Discord\Parts\Thread\Thread'); // @since 10.65.0
class_alias(\Discord\Parts\Channel\Thread\ThreadSearch::class, '\Discord\Parts\Thread\ThreadSearch'); // @since 10.65.0
class_alias(\Discord\Parts\Guild\Member\Member::class, '\Discord\Parts\User\Member'); // @since 10.65.0
