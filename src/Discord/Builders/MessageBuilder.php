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

namespace Discord\Builders;

use Discord\Builders\Components\ActionRow;
use Discord\Builders\Components\Collapsible;
use Discord\Builders\Components\CollapsibleItem;
use Discord\Builders\Components\ComponentObject;
use Discord\Builders\Components\Contracts\ComponentV2;
use Discord\Builders\Components\Interactive;
use Discord\Builders\Components\OverflowMenu;
use Discord\Builders\Components\OverflowMenuGroup;
use Discord\Builders\Components\Section;
use Discord\Builders\Components\SectionV2;
use Discord\Exceptions\FileNotFoundException;
use Discord\Helpers\Multipart;
use Discord\Http\Exceptions\RequestFailedException;
use Discord\Parts\Channel\Message\Attachment;
use Discord\Parts\Channel\Message\Message;
use Discord\Parts\Channel\Message\AllowedMentions;
use Discord\Parts\Channel\Message\MessageReference;
use Discord\Parts\Channel\Message\SharedClientTheme;
use Discord\Parts\Channel\Message\Poll\PollCreateRequest as Poll;
use Discord\Parts\Channel\Message\Embed\Embed;
use Discord\Parts\Channel\Message\Embed\Audio;
use Discord\Parts\Guild\Sticker;
use Discord\Parts\Part;
use Discord\Repository\Channel\MessageRepository;
use Discord\Repository\PrivateChannelRepository;
use JsonSerializable;

use function Discord\poly_strlen;

/**
 * Helper class used to build messages.
 *
 * @since 7.0.0
 *
 * @author David Cole <david.cole1340@gmail.com>
 */
class MessageBuilder extends Builder implements JsonSerializable
{
    use ComponentsTrait;

    /**
     * Content of the message.
     *
     * @var string|null
     */
    protected $content;

    /**
     * A nonce that can be used for message roundtrips with the gateway (up to 25 characters).
     *
     * @var int|string|null
     */
    protected $nonce;

    /**
     * Whether the message is text-to-speech.
     *
     * @var bool|null
     */
    protected $tts;

    /**
     * Array of embeds to send with the message.
     *
     * @var array[]|null
     */
    protected $embeds;

    /**
     * Allowed mentions object for the message.
     *
     * @var AllowedMentions|array|null
     */
    protected $allowed_mentions;

    /**
     * Include to make your message a reply or a forward.
     *
     * @var MessageReference|null
     */
    protected $message_reference;

    /**
     * IDs of up to 3 stickers in the server to send in the message.
     *
     * @var string[]
     */
    protected $sticker_ids = [];

    /**
     * Files to send with this message.
     *
     * @var array[]
     */
    protected $files = [];

    /**
     * Attachments to send with this message.
     *
     * @var AttachmentRequestBuilder[]
     */
    protected $attachments;

    /**
     * Flags to send with this message.
     *
     * @var int|null
     */
    protected $flags;

    /**
     * Whether to enforce the nonce.
     *
     * @var bool|null
     */
    protected $enforce_nonce;

    /**
     * The poll for the message.
     *
     * @var Poll|null
     */
    protected $poll;

    /**
     * Shared client theme for the message.
     *
     * @var SharedClientTheme|null
     */
    protected $shared_client_theme;

    /**
     * Override the default username of the webhook.
     *
     * @var string|null
     */
    protected $username;

    /**
     * Override the default avatar of the webhook.
     *
     * @var string|null
     */
    protected $avatar_url;

    /**
     * Creates a new message builder.
     *
     * @return static
     */
    /**
     * Creates a new message builder.
     *
     * Components start unset, so a message or edit leaves them out of the request unless they are
     * added, or cleared on purpose with `setComponents([])`.
     */
    public function __construct()
    {
        $this->components = null;
    }

    public static function new(): static
    {
        return new static();
    }

    /**
     * Creates the message in the given repository.
     *
     * @param MessageRepository|PrivateChannelRepository $repository
     *
     * @return Message
     *
     * @since 10.41.0
     */
    public function create(MessageRepository|PrivateChannelRepository $repository): Message
    {
        return $repository->create($this->jsonSerialize());
    }

    /**
     * Sets the content of the message.
     *
     * @param string $content Content of the message. Maximum 2000 characters.
     *
     * @throws \LengthException
     *
     * @return self
     */
    public function setContent(string $content): self
    {
        if (poly_strlen($content) > 2000) {
            throw new \LengthException('Message content must be less than or equal to 2000 characters.');
        }

        $this->content = $content;

        return $this;
    }

    /**
     * Retrieves the content of the message.
     *
     * @return string|null
     */
    public function getContent(): ?string
    {
        return $this->content ?? null;
    }

    /**
     * Sets the nonce of the message. Only used for sending message.
     *
     * @param int|string|null $nonce Nonce of the message.
     *
     * @throws \LengthException `$nonce` string exceeds 25 characters.
     *
     * @return self
     */
    public function setNonce($nonce = null): self
    {
        if (is_string($nonce) && poly_strlen($nonce) > 25) {
            throw new \LengthException('Message nonce must be less than or equal to 25 characters.');
        }

        $this->nonce = $nonce;

        return $this;
    }

    /**
     * Retrieves the nonce value associated with the message.
     *
     * @return int|string|null
     */
    public function getNonce(): int|string|null
    {
        return $this->nonce ?? null;
    }

    /**
     * Sets the TTS status of the message. Only used for sending message or executing webhook.
     *
     * @param bool|null $tts
     *
     * @return self
     */
    public function setTts(?bool $tts = null): self
    {
        $this->tts = $tts;

        return $this;
    }

    /**
     * Returns the value of TTS of the builder.
     *
     * @return bool
     */
    public function getTts(): bool
    {
        return $this->tts ?? false;
    }

    /**
     * Sets the embeds for the message. Clears the existing embeds in the process.
     *
     * @param Embed[]|array $embeds
     *
     * @return self
     */
    public function setEmbeds(array $embeds): self
    {
        $this->embeds = [];

        return $this->addEmbed(...$embeds);
    }

    /**
     * Adds an embed to the builder.
     *
     * @param Embed|array ...$embeds
     *
     * @throws \OverflowException Builder exceeds 10 embeds.
     *
     * @return self
     */
    public function addEmbed(...$embeds): self
    {
        foreach ($embeds as $embed) {
            $embed = self::prepareOutboundEmbed($embed);

            if (isset($this->embeds) && count($this->embeds) >= 10) {
                throw new \OverflowException('You can only have 10 embeds per message.');
            }

            $this->embeds[] = $embed;
        }

        return $this;
    }

    /**
     * Returns all the embeds in the builder.
     *
     * @return array[]|null
     */
    public function getEmbeds(): ?array
    {
        return $this->embeds ?? null;
    }

    /** Reject received website previews in bot/webhook message payloads. */
    private static function validateOutboundEmbed($embed): void
    {
        $embed = (array) $embed;
        if (($embed['type'] ?? null) === Embed::TYPE_COMPONENTS || array_key_exists('components', $embed)) {
            throw new \InvalidArgumentException('Component embeds are received website previews; use ComponentEmbedBuilder for website JSON.');
        }
    }

    /** Normalize authored audio without modifying received embed metadata. */
    private static function prepareOutboundEmbed($embed): array
    {
        $embed = $embed instanceof Embed ? $embed->getRawAttributes() : (array) $embed;
        self::validateOutboundEmbed($embed);

        if (isset($embed['audio'])) {
            $embed['audio'] = self::prepareEmbedAudio($embed['audio']);
        }

        return $embed;
    }

    /** Retain only the fields accepted by RichEmbedAudio. */
    private static function prepareEmbedAudio($audio): array|\stdClass
    {
        if ($audio instanceof Audio) {
            $audio = $audio->getRawAttributes();
        } elseif ($audio instanceof \stdClass) {
            $audio = (array) $audio;
        }
        if (! is_array($audio) || ($audio !== [] && array_is_list($audio))) {
            throw new \InvalidArgumentException('Embed audio must be an object or null.');
        }
        foreach (['url' => 2048, 'description' => 4096] as $field => $limit) {
            if (! isset($audio[$field])) {
                continue;
            }
            if (! is_string($audio[$field])) {
                throw new \InvalidArgumentException("Embed audio {$field} must be a string or null.");
            }
            if (poly_strlen($audio[$field]) > $limit) {
                throw new \LengthException("Embed audio {$field} cannot exceed {$limit} characters.");
            }
        }
        $audio = array_intersect_key($audio, ['url' => true, 'description' => true]);

        return $audio === [] ? new \stdClass() : $audio;
    }

    /**
     * Sets the allowed mentions object of the message.
     *
     * @link https://docs.discord.com/developers/resources/channel#allowed-mentions-object
     *
     * @param AllowedMentions|array|null $allowed_mentions
     *
     * @return self
     */
    public function setAllowedMentions(AllowedMentions|array|null $allowed_mentions = null): self
    {
        $this->allowed_mentions = $allowed_mentions;

        return $this;
    }

    /**
     * Gets the allowed mentions object for the message, or null when unset.
     *
     * @return array|null
     */
    public function getAllowedMentions(): ?array
    {
        return $this->allowed_mentions ?? null;
    }

    /**
     * Sets this message as a reply to another message. Only used for sending message.
     *
     * @param Message|null $message
     * @param ?bool|null   $fail_if_not_exists Whether to error if the referenced message doesn't exist (default true).
     *
     * @return self
     *
     * @since 10.50.0 Added `fail_if_not_exists` parameter
     */
    public function setReplyTo(?Message $message = null, ?bool $fail_if_not_exists = null): self
    {
        $this->setMessageReference($message, MessageReference::TYPE_DEFAULT, $fail_if_not_exists);

        return $this;
    }

    /**
     * Retrieves the message that this builder is set to reply to, if any.
     *
     * @return Message|null
     */
    public function getReplyTo(): ?Message
    {
        if (isset($this->message_reference) && $this->message_reference->type === MessageReference::TYPE_DEFAULT) {
            if ($message = $this->message_reference->message) {
                return $message;
            }
        }

        return null;
    }

    /**
     * Sets this message as a forward of another message. Only used for sending message.
     *
     * @param Message|null $message
     * @param ?bool|null   $fail_if_not_exists Whether to error if the referenced message doesn't exist (default true).
     *
     * @return self
     *
     * @since 10.50.0 Added `fail_if_not_exists` parameter
     */
    public function setForward(?Message $message = null, ?bool $fail_if_not_exists = null): self
    {
        $this->setMessageReference($message, MessageReference::TYPE_FORWARD, $fail_if_not_exists);

        return $this;
    }

    /**
     * Retrieves the forwarded message associated with this builder, if any.
     *
     * @return Message|null
     */
    public function getForward(): ?Message
    {
        if (isset($this->message_reference) && $this->message_reference->type === MessageReference::TYPE_FORWARD) {
            if ($message = $this->message_reference->message) {
                return $message;
            }
        }

        return null;
    }

    /**
     * Include to make your message a reply or a forward.
     *
     * @param MessageReference|Message|null $message_reference
     * @param int                           $type               If passing a Message, the type of message reference (0 = DEFAULT/REPLY, 1 = FORWARD).
     * @param ?bool|null                    $fail_if_not_exists Whether to error if the referenced message doesn't exist (default true).
     *
     * @throws \InvalidArgumentException If the message reference is a forward and the channel_id is null, or the bot cannot view the referenced channel.
     *
     * @return self
     *
     * @since 10.50.0
     */
    public function setMessageReference(MessageReference|Message|null $message_reference = null, int $type = MessageReference::TYPE_DEFAULT, ?bool $fail_if_not_exists = null): self
    {
        if ($message_reference !== null) {
            if ($message_reference instanceof Message) {
                $attr = ['type' => $type];

                if ($message_reference->id !== null) {
                    $attr['message_id'] = $message_reference->id;
                }

                if ($message_reference->channel_id !== null) {
                    $attr['channel_id'] = $message_reference->channel_id;
                }

                if ($message_reference->guild_id !== null) {
                    $attr['guild_id'] = $message_reference->guild_id;
                }

                if ($fail_if_not_exists !== null) {
                    $attr['fail_if_not_exists'] = $fail_if_not_exists;
                }

                /** @var MessageReference|null $message_reference */
                $message_reference = $message_reference->getDiscord()->getFactory()->part(MessageReference::class, $attr);
            }

            if ($message_reference->type === MessageReference::TYPE_FORWARD) {
                if ($message_reference->channel_id === null) {
                    throw new \InvalidArgumentException('Cannot set a forward message reference without a channel_id.');
                }

                if ($channel = $message_reference->getDiscord()->getChannel($message_reference->channel_id)) {
                    if ($botperms = $channel->getBotPermissions()) {
                        if (! $botperms->view_channel) {
                            throw new \InvalidArgumentException('Cannot set a forward message reference for a channel the bot cannot view.');
                        }
                    }
                }
            }
        }

        $this->message_reference = $message_reference;

        return $this;
    }

    /**
     * Retrieves the message reference from the builder.
     *
     * @since 10.50.0
     */
    public function getMessageReference(): ?MessageReference
    {
        return $this->message_reference ?? null;
    }

    /**
     * Removes a component from the builder.
     *
     * @param ComponentObject $component Component to remove.
     *
     * @return self
     */
    public function removeComponent($component): self
    {
        if (! isset($this->components)) {
            return $this;
        }

        $index = array_search($component, $this->components, true);
        if ($index !== false) {
            array_splice($this->components, $index, 1);
        }

        return $this;
    }

    /**
     * Adds a component to the builder.
     *
     * @param ComponentObject $component Component to add.
     *
     * @throws \InvalidArgumentException Component is not a valid type.
     * @throws \OverflowException        Builder exceeds component limits.
     *
     * @return self
     */
    public function addComponent($component): self
    {
        if (! in_array('Message', $component::USAGE, true)) {
            throw new \InvalidArgumentException('Invalid component type for messages.');
        }

        if ($component instanceof Interactive || $component instanceof OverflowMenu) {
            $component = ActionRow::new()->addComponent($component);
        }

        if ($component instanceof ComponentV2 || $this->containsOverflowMenu([$component])) {
            $this->setIsComponentsV2Flag();
        }

        $this->components ??= [];

        if ($this->flags & Message::FLAG_IS_COMPONENTS_V2) {
            $this->enforceV2Limits();
            $this->assertTotalComponentLimit([...$this->components, $component]);
        } else {
            $this->enforceV1Limits($component);
        }

        $this->components[] = $component;

        return $this;
    }

    /**
     * Validates the total number of components added to the message.
     *
     * @throws \OverflowException If the total number of components is 40 or more.
     */
    protected function enforceV2Limits(): void
    {
        if ($this->countTotalComponents() >= 40) {
            throw new \OverflowException('You can only add 40 components to a v2 message');
        }
    }

    /**
     * Enforces the component limits and structure for v1 messages.
     *
     * @param ComponentObject $component
     *
     * @throws \OverflowException        If more than 5 components are added.
     * @throws \InvalidArgumentException If a component is not an ActionRow or is not properly wrapped.
     */
    protected function enforceV1Limits(ComponentObject $component): void
    {
        if (! $component instanceof ActionRow) {
            throw new \InvalidArgumentException('You can only add action rows as components to v1 messages. Put your other components inside an action row.');
        }

        if (count($this->components) >= 5) {
            throw new \OverflowException('You can only add 5 components to a v1 message');
        }
    }

    /**
     * Recursively counts the total number of components, including nested components, in the given array.
     *
     * @return int
     */
    public function countTotalComponents(?array $components = null): int
    {
        $components ??= $this->components ?? [];

        $total = count($components);
        foreach ($components as $component) {
            $data = $component instanceof Part ? $component->getRawAttributes() : (array) $component;
            $children = $component instanceof ComponentObject && method_exists($component, 'getComponents')
                ? $component->getComponents()
                : ($data['components'] ?? []);
            $accessories = array_filter($this->sectionAccessories($component, $data), fn ($accessory) => $accessory !== null);
            $groups = $component instanceof OverflowMenu ? $component->getGroups() : ($data['groups'] ?? []);

            $total += $this->countTotalComponents($children);
            $total += $this->countTotalComponents($this->collapsibleChildren($component, $data));
            $total += $this->countTotalComponents($accessories);
            foreach ($groups as $group) {
                $items = match (true) {
                    $group instanceof OverflowMenuGroup => $group->getComponents(),
                    $group instanceof Part => $group->getRawAttributes()['components'] ?? [],
                    default => ((array) $group)['components'] ?? [],
                };
                $total += $this->countTotalComponents($items);
            }
        }

        return $total;
    }

    /**
     * Finds an overflow menu in a builder tree or a hydrated message payload.
     * @param  array $components Components in display order.
     * @return bool
     */
    protected function containsOverflowMenu(array $components): bool
    {
        foreach ($components as $component) {
            if ($component instanceof OverflowMenu) {
                return true;
            }

            $data = $component instanceof Part ? $component->getRawAttributes() : (array) $component;
            if (($data['type'] ?? null) === ComponentObject::TYPE_OVERFLOW_MENU) {
                return true;
            }

            $children = $component instanceof ComponentObject && method_exists($component, 'getComponents')
                ? $component->getComponents()
                : ($data['components'] ?? []);
            $accessories = array_filter($this->sectionAccessories($component, $data), fn ($accessory) => $accessory !== null);
            if ($this->containsOverflowMenu($children) || $this->containsOverflowMenu($this->collapsibleChildren($component, $data)) || $this->containsOverflowMenu($accessories)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns the accessories of a Section (v1) or Section v2, keyed by their payload field.
     * Unset accessories are null.
     *
     * @param mixed      $component                  Builder, part, or payload array.
     * @param array      $data                       Raw attributes of the component.
     * @param mixed|null $data['accessory']          Section (v1) accessory: Thumbnail, Button, or OverflowMenu.
     * @param mixed|null $data['leading_accessory']  Section v2 leading accessory: Thumbnail.
     * @param mixed|null $data['trailing_accessory'] Section v2 trailing accessory: Thumbnail, Button, or OverflowMenu.
     *
     * @return array<string, mixed|null> Keys `accessory`, `leading_accessory`, and `trailing_accessory`.
     */
    protected function sectionAccessories($component, array $data): array
    {
        if ($component instanceof SectionV2) {
            return [
                'accessory' => null,
                'leading_accessory' => $component->getLeadingAccessory(),
                'trailing_accessory' => $component->getTrailingAccessory(),
            ];
        }

        if ($component instanceof Section) {
            return [
                'accessory' => $component->getAccessory(),
                'leading_accessory' => null,
                'trailing_accessory' => null,
            ];
        }

        return [
            'accessory' => $data['accessory'] ?? null,
            'leading_accessory' => $data['leading_accessory'] ?? null,
            'trailing_accessory' => $data['trailing_accessory'] ?? null,
        ];
    }

    /**
     * Returns the components nested in a collapsible's items, which are not components themselves.
     *
     * @param mixed $component Builder, part, or payload array.
     * @param array $data      Raw attributes of the component.
     *
     * @return array
     */
    protected function collapsibleChildren($component, array $data): array
    {
        $items = $component instanceof Collapsible ? $component->getItems() : ($data['items'] ?? []);
        if (! is_iterable($items)) {
            return [];
        }

        $children = [];
        foreach ($items as $item) {
            $components = match (true) {
                $item instanceof CollapsibleItem => $item->getComponents(),
                $item instanceof Part => $item->getRawAttributes()['components'] ?? [],
                default => ((array) $item)['components'] ?? [],
            };
            foreach ($components as $child) {
                $children[] = $child;
            }
        }

        return $children;
    }

    /** Reject oversized trees, including children added after the parent was attached. */
    protected function assertTotalComponentLimit(array $components): void
    {
        if ($this->countTotalComponents($components) > 40) {
            throw new \OverflowException('You can only add 40 components to a message');
        }
    }

    /**
     * Returns all the components in the builder.
     *
     * @return ComponentObject[]
     */
    public function getComponents(): array
    {
        return $this->components ?? [];
    }

    /**
     * Sets the stickers of the builder. Removes the existing stickers in the process.
     *
     * @param Sticker[]|string[]|null $stickers New sticker ids.
     *
     * @return self
     */
    public function setStickers(?array $stickers = null): self
    {
        $this->sticker_ids = [];

        foreach ($stickers ?? [] as $sticker) {
            $this->addSticker($sticker);
        }

        return $this;
    }

    /**
     * Adds a sticker to the builder. Only used for sending message or creating forum thread.
     *
     * @param Sticker|string $sticker Sticker to add.
     *
     * @throws \OverflowException Builder exceeds 3 stickers.
     *
     * @return self
     */
    public function addSticker($sticker): self
    {
        if (count($this->sticker_ids) >= 3) {
            throw new \OverflowException('You can only add 3 stickers to a message');
        }

        if ($sticker instanceof Sticker) {
            $sticker = $sticker->id;
        }

        $this->sticker_ids[] = $sticker;

        return $this;
    }

    /**
     * Removes a sticker from the builder.
     *
     * @param Sticker|string $sticker Sticker to remove.
     *
     * @return self
     */
    public function removeSticker($sticker): self
    {
        if ($sticker instanceof Sticker) {
            $sticker = $sticker->id;
        }

        if (($idx = array_search($sticker, $this->sticker_ids)) !== false) {
            array_splice($this->sticker_ids, $idx, 1);
        }

        return $this;
    }

    /**
     * Returns all the sticker ids in the builder.
     *
     * @return string[]
     */
    public function getStickers(): array
    {
        return $this->sticker_ids;
    }

    /**
     * Sets the files to be attached to the message.
     *
     * @param array|null $files An array of files to attach.
     *
     * @return self
     */
    public function setFiles(?array $files = null): self
    {
        $this->files = $files ?? [];

        return $this;
    }

    /**
     * Adds a file attachment to the builder.
     *
     * Note this is a synchronous function which uses `file_get_contents` and therefore
     * should not be used when requesting files from an online resource. Fetch the content
     * asynchronously and use the `addFileFromContent` function for tasks like these.
     *
     * @param string      $filepath Path to the file to send.
     * @param string|null $filename Name to send the file as. `null` for the base name of `$filepath`.
     *
     * @return self
     */
    public function addFile(string $filepath, ?string $filename = null): self
    {
        if (! file_exists($filepath)) {
            throw new FileNotFoundException("File does not exist at path {$filepath}.");
        }

        return $this->addFileFromContent($filename ?? basename($filepath), file_get_contents($filepath));
    }

    /**
     * Returns the number of files attached to the builder.
     *
     * @return int
     */
    public function numFiles(): int
    {
        return count($this->files);
    }

    /**
     * Retrieves the files attached to the message builder.
     *
     * @return array[]
     */
    public function getFiles(): array
    {
        return $this->files;
    }

    /**
     * Adds a file attachment to the builder with a given filename and content.
     *
     * @param string $filename Name to send the file as.
     * @param string $content  Content of the file.
     *
     * @return self
     */
    public function addFileFromContent(string $filename, string $content): self
    {
        $this->files[] = [$filename, $content];

        return $this;
    }

    /**
     * Removes all files from the builder.
     *
     * @return self
     */
    public function clearFiles(): self
    {
        $this->files = [];

        return $this;
    }

    /**
     * JSON-encoded body of non-file params, only for multipart/form-data requests.
     *
     * @throws \RuntimeException If encoding the message to JSON fails.
     *
     * @return string
     *
     * @since 10.50.0
     */
    public function getPayloadJson(): string
    {
        if (($jsonEncoded = json_encode($this)) === false) {
            throw new \RuntimeException('Failed to encode message to JSON: '.json_last_error_msg());
        }

        return $jsonEncoded;
    }

    /**
     * Sets the attachments of the builder. Removes the existing attachments in the process.
     *
     * @param array|null $attachments An array of attachments to set, or null to clear the attachments.
     *
     * @return self
     */
    public function setAttachments(?array $attachments = null): self
    {
        if ($attachments === null) {
            $this->attachments = null;
        } else {
            $this->attachments = [];
        }

        foreach ($attachments ?? [] as $attachment) {
            $this->addAttachment($attachment);
        }

        return $this;
    }

    /**
     * Adds attachment(s) to the builder.
     *
     * @param AttachmentRequestBuilder|Attachment|string|int ...$attachments Attachment objects or IDs to add
     *
     * @return self
     */
    public function addAttachment(...$attachments): self
    {
        foreach ($attachments as $attachment) {
            if ($attachment instanceof Attachment) {
                $attachment = AttachmentRequestBuilder::new($attachment->id)
                    ->setFilename($attachment->filename)
                    ->setTitle($attachment->title)
                    ->setDescription($attachment->description)
                    ->setDurationSecs($attachment->duration_secs)
                    ->setWaveform($attachment->waveform)
                    ->setIsSpoiler($attachment->is_spoiler);
            } elseif (! $attachment instanceof AttachmentRequestBuilder) {
                $attachment = AttachmentRequestBuilder::new((string) $attachment);
            }

            $this->attachments[] = $attachment;
        }

        return $this;
    }

    /**
     * Returns all the attachments in the builder.
     *
     * The array consists of only the raw attributes of the attachments if they were added as Attachment objects.
     *
     * @return AttachmentRequestBuilder[]
     */
    public function getAttachments(): array
    {
        return $this->attachments ?? [];
    }

    /**
     * Removes all attachments from the message.
     *
     * @return self
     */
    public function clearAttachments(): self
    {
        $this->attachments = null;

        return $this;
    }

    /**
     * Sets the flags of the message.
     * Only `SUPPRESS_EMBEDS`, `SUPPRESS_NOTIFICATIONS`, `IS_VOICE_MESSAGE`, and `IS_COMPONENTS_V2` can be set for the Create Message endpoint.
     *
     * @param int $flags
     *
     * @since 10.0.0
     *
     * @return self
     */
    public function setFlags(int $flags): self
    {
        $this->flags = $flags;

        return $this;
    }

    /**
     * @deprecated 10.0.0 Use MessageBuilder::setFlags()
     */
    #[\Deprecated(message: 'Use MessageBuilder::setFlags()', since: '10.0.0')]
    public function _setFlags(int $flags): self
    {
        return $this->setFlags($flags);
    }

    /**
     * Sets or unsets the SUPPRESS_EMBEDS flag for the message.
     *
     * @since 10.19.0
     *
     * @param  bool $enable
     * @return self
     */
    public function setSuppressEmbedsFlag(bool $enable = true): self
    {
        if ($enable) {
            if (! ($this->flags & Message::FLAG_SUPPRESS_EMBEDS)) {
                $this->flags |= Message::FLAG_SUPPRESS_EMBEDS;
            }
        } elseif ($this->flags & Message::FLAG_SUPPRESS_EMBEDS) {
            $this->flags &= ~Message::FLAG_SUPPRESS_EMBEDS;
        }

        return $this;
    }

    /**
     * Sets or unsets the SUPPRESS_NOTIFICATIONS flag for the message.
     *
     * @since 10.19.0
     *
     * @param  bool $enable
     * @return self
     */
    public function setSuppressNotificationsFlag(bool $enable = true): self
    {
        if ($enable) {
            if (! ($this->flags & Message::FLAG_SUPPRESS_NOTIFICATIONS)) {
                $this->flags |= Message::FLAG_SUPPRESS_NOTIFICATIONS;
            }
        } elseif ($this->flags & Message::FLAG_SUPPRESS_NOTIFICATIONS) {
            $this->flags &= ~Message::FLAG_SUPPRESS_NOTIFICATIONS;
        }

        return $this;
    }

    /**
     * Sets or unsets the IS_VOICE_MESSAGE flag for the message.
     *
     * @since 10.19.0
     *
     * @param  bool $enable
     * @return self
     */
    public function setIsVoiceMessageFlag(bool $enable = true): self
    {
        if ($enable) {
            if (! ($this->flags & Message::FLAG_IS_VOICE_MESSAGE)) {
                $this->flags |= Message::FLAG_IS_VOICE_MESSAGE;
            }
        } elseif ($this->flags & Message::FLAG_IS_VOICE_MESSAGE) {
            $this->flags &= ~Message::FLAG_IS_VOICE_MESSAGE;
        }

        return $this;
    }

    /**
     * Sets or unsets the IS_COMPONENTS_V2 flag for the message.
     * Once a message has been sent with this flag, it can't be removed from that message.
     *
     * When the `IS_COMPONENTS_V2` flag is set, any of the used `content`, `embeds`, `sticker_ids`, `poll`, or `shared_client_theme` fields must have their values reset to empty.
     * For `content`, `poll`, and `shared_client_theme`, this is `null`.
     * For `embeds` and `sticker_ids` this is `[]`.
     * Failing to do this will result in a 400 BAD REQUEST response.
     *
     * @deprecated 10.19.0 use `MessageBuilder::setIsComponentsV2Flag()` instead.
     *
     * @param  bool $enable
     * @return self
     */
    #[\Deprecated(message: 'use `MessageBuilder::setIsComponentsV2Flag()` instead.', since: '10.19.0')]
    public function setV2Flag(bool $enable = true): self
    {
        return $this->setIsComponentsV2Flag($enable);
    }

    /**
     * Sets or unsets the IS_COMPONENTS_V2 flag for the message.
     * Once a message has been sent with this flag, it can't be removed from that message.
     *
     * When the `IS_COMPONENTS_V2` flag is set, any of the used `content`, `embeds`, `sticker_ids`, or `poll` fields must have their values reset to empty.
     * For `content` and `poll` this is `null`.
     * For `embeds` and `sticker_ids` this is `[]`.
     * Failing to do this will result in a 400 BAD REQUEST response.
     *
     * @since 10.19.0
     *
     * @param  bool $enable
     * @return self
     */
    public function setIsComponentsV2Flag(bool $enable = true): self
    {
        if ($enable) {
            if (! ($this->flags & Message::FLAG_IS_COMPONENTS_V2)) {
                $this->flags |= Message::FLAG_IS_COMPONENTS_V2;
            }
        } elseif ($this->flags & Message::FLAG_IS_COMPONENTS_V2) {
            $this->flags &= ~Message::FLAG_IS_COMPONENTS_V2;
        }

        return $this;
    }

    /**
     * Get the current flags of the message.
     *
     * @return int
     */
    public function getFlags(): int
    {
        return $this->flags ?? 0;
    }

    /**
     * If true and nonce is present, it will be checked for uniqueness in the past few minutes.
     * If another message was created by the same author with the same nonce,
     * that message will be returned and no new message will be created.
     *
     * @param bool $enforce_nonce
     *
     * @return self
     */
    public function setEnforceNonce(bool $enforce_nonce = true): self
    {
        $this->enforce_nonce = $enforce_nonce;

        return $this;
    }

    /**
     * Retrieves the value indicating whether the nonce should be enforced.
     *
     * @return bool|null
     */
    public function getEnforceNonce(): ?bool
    {
        return $this->enforce_nonce ?? null;
    }

    /**
     * Sets the poll of the message.
     *
     * @param Poll|null $poll
     *
     * @return self
     */
    public function setPoll($poll = null): self
    {
        $this->poll = $poll;

        return $this;
    }

    /**
     * Returns the poll of the message.
     *
     * @return Poll|null
     */
    public function getPoll(): ?Poll
    {
        return $this->poll;
    }

    /**
     * Sets the shared client theme of the message.
     *
     * @since 10.49.0
     *
     * @param SharedClientTheme|null $shared_client_theme
     *
     * @return self
     */
    public function setSharedClientTheme($shared_client_theme = null): self
    {
        $this->shared_client_theme = $shared_client_theme;

        return $this;
    }

    /**
     * Returns the shared client theme of the message.
     *
     * @return SharedClientTheme|null
     */
    public function getSharedClientTheme(): ?SharedClientTheme
    {
        return $this->shared_client_theme;
    }

    /**
     * Override the default username of the webhook. Only used for executing webhook.
     *
     * @param string $username New webhook username.
     *
     * @throws \LengthException `$username` exceeds 80 characters.
     *
     * @return self
     */
    public function setUsername(string $username): self
    {
        if (poly_strlen($username) > 80) {
            throw new \LengthException('Username can be only up to 80 characters.');
        }

        $this->username = $username;

        return $this;
    }

    /**
     * Retrieves the username associated with the message, if set.
     *
     * @return string|null
     */
    public function getUsername(): ?string
    {
        return $this->username ?? null;
    }

    /**
     * Override the default avatar URL of the webhook. Only used for executing webhook.
     *
     * @param string $avatar_url New webhook avatar URL.
     *
     * @return self
     */
    public function setAvatarUrl(string $avatar_url): self
    {
        $this->avatar_url = $avatar_url;

        return $this;
    }

    /**
     * Retrieves the avatar URL associated with the webhook. Only used for executing webhook.
     *
     * @return string|null
     */
    public function getAvatarUrl(): ?string
    {
        return $this->avatar_url ?? null;
    }

    /**
     * Returns a boolean that determines whether the message needs to
     * be sent via multipart request, i.e. contains files.
     *
     * V2 components are not supported for multipart requests as files are disallowed.
     *
     * @return bool
     */
    public function requiresMultipart(): bool
    {
        return isset($this->files);
    }

    /**
     * Converts the request to a multipart request.
     *
     * @internal
     *
     * @param bool $payload Whether to include the JSON payload in the response.
     *
     * @throws \RuntimeException If encoding the message to JSON fails.
     *
     * @return Multipart
     */
    public function toMultipart(bool $payload = true): Multipart
    {
        $fields = [];

        if ($payload) {
            $fields = [
                [
                    'name' => 'payload_json',
                    'content' => $this->getPayloadJson(),
                    'headers' => [
                        'Content-Type' => 'application/json',
                    ],
                ],
            ];
        }

        foreach ($this->files as $idx => [$filename, $content]) {
            $fields[] = [
                'name' => 'file'.$idx,
                'content' => $content,
                'filename' => $filename,
            ];
        }

        return new Multipart($fields);
    }

    /**
     * @inheritDoc
     */
    #[\Override]
    public function jsonSerialize(): array
    {
        $empty = true;
        $body = [];

        if (isset($this->content)) {
            if (! ($this->flags & Message::FLAG_IS_COMPONENTS_V2)) {
                $body['content'] = $this->content;
                $empty = false;
            }
        }

        if ($this->nonce !== null) {
            $body['nonce'] = $this->nonce;
        }

        if (isset($this->username)) {
            $body['username'] = $this->username;
        }

        if (isset($this->avatar_url)) {
            $body['avatar_url'] = $this->avatar_url;
        }

        if (isset($this->tts)) {
            $body['tts'] = $this->tts;
        }

        if (isset($this->embeds)) {
            if (! ($this->flags & Message::FLAG_IS_COMPONENTS_V2)) {
                $body['embeds'] = array_map(self::prepareOutboundEmbed(...), $this->embeds);
                $empty = false;
            }
        }

        if (isset($this->allowed_mentions)) {
            $body['allowed_mentions'] = $this->allowed_mentions;
        }

        if ($this->message_reference !== null) {
            $body['message_reference'] = $this->message_reference;

            // If this is a forward type, treat as non-empty (and will later drop other fields)
            if ($this->message_reference->type === Message::REFERENCE_FORWARD) {
                $empty = false;
            }
        }

        if (isset($this->components)) {
            $body['components'] = $this->components;
            $empty = false;
        }

        if ($this->sticker_ids) {
            if (! ($this->flags & Message::FLAG_IS_COMPONENTS_V2)) {
                $body['sticker_ids'] = $this->sticker_ids;
                $empty = false;
            }
        }

        if (! empty($this->files)) {
            if (! ($this->flags & Message::FLAG_IS_COMPONENTS_V2)) {
                $empty = false;
            }
        }

        if (isset($this->attachments)) {
            $body['attachments'] = $this->attachments;
            $empty = false;
        }

        if (isset($this->poll)) {
            if (! ($this->flags & Message::FLAG_IS_COMPONENTS_V2)) {
                $body['poll'] = $this->poll;
                $empty = false;
            }
        }

        if (isset($this->shared_client_theme)) {
            if (! ($this->flags & Message::FLAG_IS_COMPONENTS_V2)) {
                $body['shared_client_theme'] = $this->shared_client_theme;
                $empty = false;
            }
        }

        if (isset($this->flags)) {
            $body['flags'] = $this->flags;
        } elseif ($empty) {
            throw new RequestFailedException('You cannot send an empty message. Set the content or add an embed, file or poll.');
        }

        if (isset($this->enforce_nonce)) {
            $body['enforce_nonce'] = $this->enforce_nonce;
        }

        // Cannot have additional content when forwarding messages: keep only the message_reference
        if ($this->message_reference !== null) {
            if ($this->message_reference->type === Message::REFERENCE_FORWARD) {
                $body = ['message_reference' => $this->message_reference];
            }
        }

        if (isset($body['components'])) {
            if (! ($this->flags & Message::FLAG_IS_COMPONENTS_V2) && $this->containsOverflowMenu($body['components'])) {
                throw new \InvalidArgumentException('Overflow menus require the Components V2 message flag.');
            }

            $this->assertTotalComponentLimit($body['components']);
        }

        return $body;
    }
}
