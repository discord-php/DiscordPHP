.. _v11-migration:

==================
v11 Migration Plan
==================

DiscordPHP v10 continues to support ``"php": "^8.1.2"`` while adopting PHP 8.2–8.6
features that are 100% backwards-compatible on older runtimes. This page outlines
what stays stable on v10 and what to expect in a future breaking **v11** major
release.

v10 Stability Commitment
========================

While on the v10 line:

- ``composer.json`` keeps ``"php": "^8.1.2"``.
- CI syntax-checks PHP 8.1–8.2 and runs PHPUnit on PHP 8.3, 8.4, 8.5, and **8.6**
  (plus offline Windows RPC tests on PHP 8.3, 8.5, and 8.6).
- Backwards-compatible attributes are adopted incrementally (valid PHP 8.0+
  syntax, enforced automatically on newer PHP runtimes):

  - ``#[\SensitiveParameter]`` (PHP 8.2+) on bot tokens, OAuth2 secrets,
    authorization codes, PKCE verifiers, and voice encryption keys.
  - ``#[\Override]`` (PHP 8.3+) on overridden ``Part``, repository, and gateway
    event methods.
  - ``#[\Deprecated]`` (PHP 8.4+) mirroring existing ``@deprecated`` docblocks.
  - Targeted ``#[\NoDiscard]`` (PHP 8.5+) only on pure/factory methods such as
    ``Factory::part()`` and ``Factory::repository()``.
    Async fire-and-forget operations (e.g. ``sendMessage()``, ``save()``,
    ``delete()``) will **not** be marked ``#[\NoDiscard]``.

- Runtime-gated native C fast paths (``function_exists()`` / ``class_exists()``)
  may be used internally when beneficial while keeping identical behavior on
  PHP 8.1+.

Planned v11 Breaking Changes
============================

A future **v11** branch will raise the minimum PHP requirement and remove legacy
compatibility layers so the codebase can adopt modern PHP 8.4–8.6 idioms
directly.

1. Minimum PHP Version Bump
---------------------------

- **Done on the** ``v11`` **branch:** ``composer.json`` requires ``"php": "^8.6"``.
- CI (PHPUnit, Windows RPC, syntax, style, docs, OpenAPI) runs on PHP 8.6 only;
  the PHP 8.1/8.2 syntax-only matrices and the 8.0–8.4 Docker images are gone.
- ``list()`` (deprecated in PHP 8.6) is replaced with short array destructuring,
  and avatar size bounds use ``clamp()``.
- PHP 8.x idioms applied across ``src/``, ``tests/``, ``scripts/`` and ``examples/``
  (Rector ``UP_TO_PHP_86`` level set plus reflection-checked scripts):

  - ``#[\Override]`` on ~376 overriding methods, ~281 overriding properties and
    39 redeclared class constants (PHP 8.6), so silent signature drift is a
    compile-time error.
  - Typed class constants (PHP 8.3) on ~890 constants. **Breaking:** subclasses
    that redeclare a constant must keep its type.
  - ``readonly`` properties/classes and constructor promotion on value objects
    (``AccessToken``, ``DeviceAuthorization``, ``CacheTokenStore``,
    ``WindowsPipeConnector``, OpenAPI tooling). **Breaking:** these can no longer
    be mutated or extended.
  - ``#[\Deprecated]`` (PHP 8.4) mirroring ``@deprecated`` on 72 public methods
    and constants. Magic ``get/set*Attribute`` mutators and ``AbstractRepository``
    cache/ArrayAccess methods keep docblock-only deprecation because the library
    still calls them internally.
  - ``#[\SensitiveParameter]`` on all secrets, ``new Foo()->bar()`` without extra
    parentheses, ``array_first()``, ``array_any()`` / ``array_all()``,
    ``str_contains()`` / ``str_starts_with()`` / ``str_ends_with()``, ``match``,
    first-class callables, ``never`` return types and ``??=``.

2. Modern PHP 8.4–8.6 Syntax & API Improvements
-----------------------------------------------

- **Asymmetric visibility (PHP 8.4):** ``OAuth2\Session::$token``, ``$key`` and
  ``$lobbies`` are ``public protected(set)``; ``getToken()`` / ``getKey()`` keep
  working, and ``$session->lobbies`` no longer goes through ``__get()``.
  ``Part::$created`` stays a plain public property on purpose: repositories,
  cache wrappers and ``Message`` assign it from outside the part, and threads
  bind it **by reference** to their parent channel's flag, which asymmetric
  visibility forbids. Untyped ``$discord`` / ``$http`` / ``$factory`` references on
  parts and repositories stay ``protected`` (asymmetric visibility needs typed
  properties, and making them publicly readable would widen the API).
- **Immutable builder cloning (PHP 8.5 ``clone($obj, [...])``):** Evaluated, not
  applied: builders are fluent and mutable, ``fromPart()`` reads from a part
  rather than copying a builder, and no ``withX()`` copy helpers exist, so there is
  no clone-then-mutate code to simplify.
- **Readonly property defaults (PHP 8.6):** Evaluated; no ``readonly`` property
  is assigned a constant in a constructor (the remaining ones receive injected
  objects), so nothing changed.
- **Property hooks (PHP 8.4):** Not used on ``Part``. A hook needs a declared
  property, whereas part attributes are dynamic (``$fillable`` + ``$attributes``,
  ``get/set*Attribute`` mutators, partial gateway payloads, serialization of
  ``$attributes`` only). Declaring hooked properties would break ``fill()``,
  ``getRawAttributes()``, ``isset()`` semantics and cached data, and
  ``__get()`` dispatch is already memoised per class. Non-``Part`` classes with
  fixed properties use asymmetric visibility instead, which needs no hook body.
- **Missing vs. ``null`` attributes:** PHP 8.6 *declined* the ``__exists()``
  magic method RFC, so parts gain an explicit ``Part::hasAttribute($key)``: true
  when the raw attribute key is present, even if its value is ``null`` (which
  ``isset()`` cannot tell from missing). ``makeOptionalAttributes()`` already
  keeps explicit ``null`` in ``getCreatableAttributes()`` /
  ``getUpdatableAttributes()`` and drops missing keys.
- **Lazy child repositories (PHP 8.4 ``ReflectionClass::newLazyGhost()``):** Child
  repositories declared in a part's ``$repositories`` (``Guild::$members``,
  ``channels``, ``roles``, ``emojis``, ``stickers``, ``guild_scheduled_events``,
  …) are now created through ``Factory::lazyRepository()`` as lazy ghosts: the
  object is already the right class, but its constructor (HTTP/factory wiring and
  cache wrapper) only runs on first real use. Behaviour is identical. Measured on
  PHP 8.6 with 2,000 guilds whose 18 child repositories are all referenced but not
  used: 41.4 MB / 144 ms eager vs 36.8 MB / 113 ms lazy; repositories that are used
  cost the same. Set ``$discord->getFactory()->lazyRepositories = false`` to opt
  out. Code that inspects repository internals by reflection should call
  ``ReflectionClass::initializeLazyObject()`` first.
- **Async Promise composition (PHP 8.5 ``|>`` pipe & PHP 8.6 Partial Function
  Application):** Streamline ReactPHP ``->then(...)`` pipelines and internal
  data-transformation helpers without deeply nested closures.

  - **Done on the** ``v11`` **branch:** JSON round-trips and
    ``explode``/``array_filter``/``array_values`` chains use ``|>`` with
    partial application (``json_encode(?, JSON_THROW_ON_ERROR)``). Promise
    chains stay on ``->then()``.
  - ``foreach``-return loops with identical semantics now use ``array_any()``
    / ``array_find()`` / ``array_find_key()`` (``GroupDM`` recipients,
    ``Option::removeOption()`` / ``removeChoice()``, command-client prefix
    detection). Prefix detection now uses ``str_starts_with()`` and strips
    the prefix by byte length, so multibyte prefixes match correctly.
  - **PHP 8.6** ``Time\Duration`` **timeouts:** every public timeout accepts
    ``int|float|Time\Duration`` and is normalised once to float seconds via
    ``Discord\Helpers\Seconds::from()``: ``Button::setListener()`` /
    ``SelectMenu::setListener()`` (and their ``createListener()``),
    ``Interaction::createListener()``, ``IpcClient::request()`` /
    ``authorize()`` / ``authenticate()`` / ``authorizeAndAuthenticate()``,
    ``IpcOptions`` ``connect_timeout`` and ``WindowsPipeConnector``'s
    ``$timeout``. **Breaking (subclasses only):** overrides of the widened
    ``createListener()`` signatures must accept ``Time\Duration`` too.
- **Native standard-library replacements:** Use ``Uri\Rfc3986\Uri`` /
  ``Uri\WhatWg\Url`` (PHP 8.5), ``clamp()`` (PHP 8.6), and
  ``array_first()`` / ``array_last()`` / ``array_find()`` (PHP 8.4–8.5)
  unconditionally instead of fallback loops.

3. Removal of Deprecated v10 Surfaces
-------------------------------------

**Done on the** ``v11`` **branch.** Everything marked ``@deprecated`` /
``#[\Deprecated]`` in ``src/`` is gone. **Breaking:** code that still uses any of
the following must switch to the replacement shown.

- **Voice:** the legacy ``Discord\Voice\OldVoiceClient``, ``OldBuffer``,
  ``OggPage`` (``OldOggPage.php``), ``OldOggStream``, ``OldOpusHead``,
  ``OldOpusTags``, ``OldReceiveStream`` and ``OldRecieveStream`` classes are
  removed, together with ``Discord\Helpers\Buffer`` and the
  ``BufferTimedOutException``, ``FFmpegNotFoundException`` and
  ``LibSodiumNotFoundException`` exceptions that only they used. The voice client
  lives in ``discord-php-helpers/voice`` (``Discord::joinVoiceChannel()``).
- ``VoicePacket::__construct()`` no longer takes ``$encryption`` / ``$key`` and
  ``initBufferEncryption()`` is removed: packets are built unencrypted, encrypt
  them with ``VoiceGroupCrypto::encryptRTPPacket()``. ``VoicePacket`` now uses
  ``Discord\Voice\ByteBuffer\Buffer`` from ``discord-php-helpers/voice``.
- ``Factory::create()`` and ``Discord::factory()`` → ``Factory::part()`` /
  ``Factory::repository()``. ``Discord::getHttp()`` → ``getHttpClient()``.
- ``DiscordCommandClient`` and ``Discord\CommandClient\Command`` →
  ``MessageCommandClient`` (``Discord\MessageCommandClient\Command``).
- The ``'ready'`` client event is no longer emitted; listen for ``'init'``.
- ``Discord\Parts\Interactions\Request\Component`` →
  ``Discord\Parts\Channel\Message\Component``.
- Builders: ``MessageBuilder::_setFlags()`` → ``setFlags()``,
  ``setV2Flag()`` → ``setIsComponentsV2Flag()``; ``CommandBuilder::toArray()``
  → ``jsonSerialize()``; ``CommandAttributes::setDefaultPermission()`` →
  ``setDefaultMemberPermissions()``; ``Component::TYPE_SELECT_MENU`` →
  ``ComponentObject::TYPE_STRING_SELECT``. ``TextInput`` loses its label:
  ``TextInput::new($style, $custom_id)`` / ``new TextInput($style, $custom_id)``
  (the ``$label`` first argument and ``setLabel()`` are gone); wrap it in
  ``Label::new('Label', $textInput)``.
- Channels: ``allowText()`` / ``allowVoice()`` / ``allowInvite()`` →
  ``isTextBased()`` / ``isVoiceBased()`` / ``canInvite()``; ``sendEmbed()`` and
  ``sendFile()`` → ``sendMessage()`` with a ``MessageBuilder``;
  ``ChannelRepository::createChannel()`` / ``build()`` →
  ``ChannelBuilder::create($repository)->save()`` or ``Guild::createChannel()``
  (which now saves through ``Channel::save()`` and its permission check).
- Messages: ``Message::deleteReaction($type, ...)`` → ``deleteAllReactions()``,
  ``deleteOwnReaction()``, ``deleteUserReaction()`` or ``deleteEmojiReactions()``
  (the ``REACT_DELETE_*`` constants stay for ``MessageReaction::delete()``);
  the ``$message->message_snapshot`` property → ``message_snapshots``.
- Other parts: ``Embed::setType()`` (and type validation on hydration);
  ``Role::setColor()`` → ``setColors()``; ``Guild::validateRegion()`` and
  ``$guild->stage_instances`` → ``$channel->rtc_region`` /
  ``$channel->stage_instances``; ``$member->discriminator`` →
  ``$member->user->discriminator``; ``Permission::$manage_emojis_and_stickers``
  → ``manage_guild_expressions``; ``VoiceStateRepository::getVoiceRegions()``
  → ``Discord::listVoiceRegions()``; ``Part::$scriptData`` (store custom data
  outside the part).
- Constants (old → new):

  - ``Channel::TYPE_TEXT`` / ``TYPE_VOICE`` / ``TYPE_GROUP`` / ``TYPE_CATEGORY``
    / ``TYPE_NEWS`` / ``TYPE_ANNOUNCEMENT`` / ``TYPE_NEWS_THREAD`` /
    ``TYPE_STAGE_CHANNEL`` / ``TYPE_DIRECTORY`` / ``TYPE_FORUM`` →
    ``TYPE_GUILD_TEXT`` / ``TYPE_GUILD_VOICE`` / ``TYPE_GROUP_DM`` /
    ``TYPE_GUILD_CATEGORY`` / ``TYPE_GUILD_ANNOUNCEMENT`` (×2) /
    ``TYPE_ANNOUNCEMENT_THREAD`` / ``TYPE_GUILD_STAGE_VOICE`` /
    ``TYPE_GUILD_DIRECTORY`` / ``TYPE_GUILD_FORUM``; ``Channel::FLAG_PINNED`` →
    ``Thread::FLAG_PINNED``; ``HIDE_MEDIA_DOWNLOAD_OPTIONS`` →
    ``FLAG_HIDE_MEDIA_DOWNLOAD_OPTIONS``; ``FORUM_LAYOUT_GRID_VIEW`` →
    ``FORUM_LAYOUT_GALLERY_VIEW``.
  - ``Message::GUILD_MEMBER_JOIN``, ``USER_PREMIUM_GUILD_SUBSCRIPTION[_TIER_1..3]``,
    ``TYPE_NORMAL``, ``TYPE_USER_ADDED``, ``TYPE_USER_REMOVED``,
    ``CHANNEL_PINNED_MESSAGE``, ``CHANNEL_FOLLOW_ADD``,
    ``GUILD_DISCOVERY_*``, ``TYPE_APPLICATION_COMMAND`` → the ``TYPE_*``
    names (``TYPE_USER_JOIN``, ``TYPE_GUILD_BOOST[_TIER_n]``, ``TYPE_DEFAULT``,
    ``TYPE_RECIPIENT_ADD``, ``TYPE_RECIPIENT_REMOVE``,
    ``TYPE_CHANNEL_PINNED_MESSAGE``, ``TYPE_CHANNEL_FOLLOW_ADD``,
    ``TYPE_GUILD_DISCOVERY_*``, ``TYPE_CHAT_INPUT_COMMAND``);
    ``FLAG_SUPPRESS_EMBED`` → ``FLAG_SUPPRESS_EMBEDS``;
    ``FLAG_IS_V2_COMPONENTS`` → ``FLAG_IS_COMPONENTS_V2``.
  - ``User::FLAG_DISCORD_EMPLOYEE`` / ``FLAG_DISCORD_PARTNER`` /
    ``FLAG_HYPESQUAD_EVENTS`` / ``FLAG_EARLY_SUPPORTER`` / ``FLAG_TEAM_USER`` /
    ``FLAG_VERIFIED_BOT_DEVELOPER`` / ``FLAG_DISCORD_CERTIFIED_MODERATOR`` →
    ``FLAG_STAFF`` / ``FLAG_PARTNER`` / ``FLAG_HYPESQUAD`` /
    ``FLAG_PREMIUM_EARLY_SUPPORTER`` / ``FLAG_TEAM_PSEUDO_USER`` /
    ``FLAG_VERIFIED_DEVELOPER`` / ``FLAG_CERTIFIED_MODERATOR``.
  - ``Guild::LEVEL_OFF`` / ``LEVEL_TABLEFLIP`` / ``LEVEL_DOUBLE_TABLEFLIP`` →
    ``LEVEL_NONE`` / ``LEVEL_HIGH`` / ``LEVEL_VERY_HIGH``;
    ``Activity::TYPE_GAME`` → ``TYPE_PLAYING``; ``Role::IN_PROMPT`` →
    ``FLAG_IN_PROMPT``; ``Entry::VOICE_CHANNEL_STATUS_UPDATE`` →
    ``VOICE_CHANNEL_STATUS_CREATE``.
  - ``Op::OP_PRESENCE_UPDATE`` / ``OP_VOICE_STATE_UPDATE`` /
    ``OP_GUILD_MEMBER_CHUNK`` / ``VOICE_SELECT_PROTO`` / ``VOICE_DESCRIPTION`` /
    ``VOICE_CLIENT_UNKNOWN_15`` → ``OP_UPDATE_PRESENCE`` /
    ``OP_UPDATE_VOICE_STATE`` / ``OP_REQUEST_GUILD_MEMBERS`` /
    ``VOICE_SELECT_PROTOCOL`` / ``VOICE_SESSION_DESCRIPTION`` /
    ``VOICE_MEDIA_SINK_WANTS``; ``SessionManager::OAUTH2_DEVICE_AUTHORIZE`` →
    ``Endpoint::OAUTH2_DEVICE_AUTHORIZE``.

- ``AbstractRepository``'s synchronous cache / ``ArrayAccess`` primitives
  (``save()``, ``pull()``, ``pushItem()``, ``has()``, ``clear()``,
  ``toArray()``, ``offsetGet()`` / ``offsetExists()`` / ``offsetSet()`` /
  ``offsetUnset()``) are kept because parts, gateway handlers and the
  ``Collection`` contract rely on them, but they are now ``@internal`` rather than
  deprecated. Userland should keep using ``$part->save($reason)``,
  ``cacheGet()`` / ``cachePull()`` and ``$repository->cache``.
- **Class aliases removed.** The ``class_alias()`` shims at the end of
  ``src/Discord/functions.php`` are gone, so the old names no longer resolve
  (including ``instanceof``, type hints and cache entries serialised under an old
  name; clear such caches when upgrading). Old → new:

  - ``Discord\Repository\Guild\StageInstanceRepository`` → ``Discord\Repository\Channel\StageInstanceRepository``
  - ``Discord\Parts\Interactions\Command\Overwrite`` → ``Discord\Parts\Application\Command\CommandPermissions``
  - ``Discord\Repository\Guild\OverwriteRepository`` → ``Discord\Repository\Guild\CommandPermissionsRepository``
  - ``Discord\Parts\Channel\Attachment`` → ``Discord\Parts\Channel\Message\Attachment``
  - ``Discord\Parts\Channel\Message`` → ``Discord\Parts\Channel\Message\Message``
  - ``Discord\Parts\Channel\Reaction`` → ``Discord\Parts\Channel\Message\Reaction``
  - ``Discord\Parts\Channel\ReactionCountDetails`` → ``Discord\Parts\Channel\Message\ReactionCountDetails``
  - ``Discord\Parts\Embed\Author`` → ``Discord\Parts\Channel\Message\Embed\Author``
  - ``Discord\Parts\Embed\Embed`` → ``Discord\Parts\Channel\Message\Embed\Embed``
  - ``Discord\Parts\Embed\EmbedArticle`` → ``Discord\Parts\Channel\Message\Embed\EmbedArticle``
  - ``Discord\Parts\Embed\EmbedGifv`` → ``Discord\Parts\Channel\Message\Embed\EmbedGifv``
  - ``Discord\Parts\Embed\EmbedImage`` → ``Discord\Parts\Channel\Message\Embed\EmbedImage``
  - ``Discord\Parts\Embed\EmbedLink`` → ``Discord\Parts\Channel\Message\Embed\EmbedLink``
  - ``Discord\Parts\Embed\EmbedPollResult`` → ``Discord\Parts\Channel\Message\Embed\EmbedPollResult``
  - ``Discord\Parts\Embed\EmbedRich`` → ``Discord\Parts\Channel\Message\Embed\EmbedRich``
  - ``Discord\Parts\Embed\EmbedVideo`` → ``Discord\Parts\Channel\Message\Embed\EmbedVideo``
  - ``Discord\Parts\Embed\Field`` → ``Discord\Parts\Channel\Message\Embed\Field``
  - ``Discord\Parts\Embed\Footer`` → ``Discord\Parts\Channel\Message\Embed\Footer``
  - ``Discord\Parts\Embed\Image`` → ``Discord\Parts\Channel\Message\Embed\Image``
  - ``Discord\Parts\Embed\Provider`` → ``Discord\Parts\Channel\Message\Embed\Provider``
  - ``Discord\Parts\Embed\Thumbnail`` → ``Discord\Parts\Channel\Message\Embed\Thumbnail``
  - ``Discord\Parts\Embed\Video`` → ``Discord\Parts\Channel\Message\Embed\Video``
  - ``Discord\Parts\Channel\AnnouncementThread`` → ``Discord\Parts\Channel\Thread\AnnouncementThread``
  - ``Discord\Parts\Channel\Invite`` → ``Discord\Parts\Invite\Invite``
  - ``Discord\Parts\Channel\InviteJobStatus`` → ``Discord\Parts\Invite\InviteJobStatus``
  - ``Discord\Parts\Channel\Poll`` → ``Discord\Parts\Channel\Message\Poll\Poll``
  - ``Discord\Parts\Channel\Poll\Poll`` → ``Discord\Parts\Channel\Message\Poll\PollCreateRequest``
  - ``Discord\Parts\Channel\Poll\PollAnswer`` → ``Discord\Parts\Channel\Message\Poll\PollAnswer``
  - ``Discord\Parts\Channel\Poll\PollAnswerCount`` → ``Discord\Parts\Channel\Message\Poll\PollAnswerCount``
  - ``Discord\Parts\Channel\Poll\PollCreateRequest`` → ``Discord\Parts\Channel\Message\Poll\PollCreateRequest``
  - ``Discord\Parts\Channel\Poll\PollMedia`` → ``Discord\Parts\Channel\Message\Poll\PollMedia``
  - ``Discord\Parts\Channel\Poll\PollResults`` → ``Discord\Parts\Channel\Message\Poll\PollResults``
  - ``Discord\Parts\Channel\PrivateThread`` → ``Discord\Parts\Channel\Thread\PrivateThread``
  - ``Discord\Parts\Channel\PublicThread`` → ``Discord\Parts\Channel\Thread\PublicThread``
  - ``Discord\Parts\Channel\StageInstance`` → ``Discord\Parts\StageInstance\StageInstance``
  - ``Discord\Parts\Channel\ThreadMetadata`` → ``Discord\Parts\Channel\Thread\ThreadMetadata``
  - ``Discord\Parts\Channel\Webhook`` → ``Discord\Parts\Webhook\Webhook``
  - ``Discord\Parts\Guild\Account`` → ``Discord\Parts\Guild\Integration\Account``
  - ``Discord\Parts\Guild\Colors`` → ``Discord\Parts\Guild\Role\Colors``
  - ``Discord\Parts\Guild\CommandPermissions`` → ``Discord\Parts\Application\Command\CommandPermissions``
  - ``Discord\Parts\Guild\EntityMetadata`` → ``Discord\Parts\Guild\ScheduledEvent\EntityMetadata``
  - ``Discord\Parts\Guild\FormFieldResponse`` → ``Discord\Parts\Guild\JoinRequest\FormFieldResponse``
  - ``Discord\Parts\Guild\GuildJoinRequest`` → ``Discord\Parts\Guild\JoinRequest\GuildJoinRequest``
  - ``Discord\Parts\Guild\GuildJoinRequests`` → ``Discord\Parts\Guild\JoinRequest\GuildJoinRequests``
  - ``Discord\Parts\Guild\GuildSearch`` → ``Discord\Parts\Guild\Member\GuildSearch``
  - ``Discord\Parts\Guild\Integration`` → ``Discord\Parts\Guild\Integration\Integration``
  - ``Discord\Parts\Guild\MultipleChoiceFormFieldResponse`` → ``Discord\Parts\Guild\JoinRequest\MultipleChoiceFormFieldResponse``
  - ``Discord\Parts\Guild\NewMemberAction`` → ``Discord\Parts\Guild\NewMemberWelcome\NewMemberAction``
  - ``Discord\Parts\Guild\Onboarding`` → ``Discord\Parts\Guild\Onboarding\Onboarding``
  - ``Discord\Parts\Guild\OnboardingPrompt`` → ``Discord\Parts\Guild\Onboarding\OnboardingPrompt``
  - ``Discord\Parts\Guild\OnboardingPromptOption`` → ``Discord\Parts\Guild\Onboarding\OnboardingPromptOption``
  - ``Discord\Parts\Guild\ParagraphFormFieldResponse`` → ``Discord\Parts\Guild\JoinRequest\ParagraphFormFieldResponse``
  - ``Discord\Parts\Guild\Profile`` → ``Discord\Parts\Invite\Profile``
  - ``Discord\Parts\Guild\RecurrenceRule`` → ``Discord\Parts\Guild\ScheduledEvent\RecurrenceRule``
  - ``Discord\Parts\Guild\ResourceChannel`` → ``Discord\Parts\Guild\NewMemberWelcome\ResourceChannel``
  - ``Discord\Parts\Guild\Role`` → ``Discord\Parts\Guild\Role\Role``
  - ``Discord\Parts\Guild\RoleTags`` → ``Discord\Parts\Guild\Role\RoleTags``
  - ``Discord\Parts\Guild\ScheduledEvent`` → ``Discord\Parts\Guild\ScheduledEvent\ScheduledEvent``
  - ``Discord\Parts\Guild\ScheduledEventException`` → ``Discord\Parts\Guild\ScheduledEvent\ScheduledEventException``
  - ``Discord\Parts\Guild\ScheduledEventUser`` → ``Discord\Parts\Guild\ScheduledEvent\ScheduledEventUser``
  - ``Discord\Parts\Guild\ServerGuide`` → ``Discord\Parts\Guild\NewMemberWelcome\ServerGuide``
  - ``Discord\Parts\Guild\TermsFormFieldResponse`` → ``Discord\Parts\Guild\JoinRequest\TermsFormFieldResponse``
  - ``Discord\Parts\Guild\TextInputFormFieldResponse`` → ``Discord\Parts\Guild\JoinRequest\TextInputFormFieldResponse``
  - ``Discord\Parts\Guild\WelcomeChannel`` → ``Discord\Parts\Guild\WelcomeScreen\WelcomeChannel``
  - ``Discord\Parts\Guild\WelcomeMessage`` → ``Discord\Parts\Guild\NewMemberWelcome\WelcomeMessage``
  - ``Discord\Parts\Guild\WelcomeScreen`` → ``Discord\Parts\Guild\WelcomeScreen\WelcomeScreen``
  - ``Discord\Parts\Interactions\Command\Choice`` → ``Discord\Parts\Application\Command\Choice``
  - ``Discord\Parts\Interactions\Command\Command`` → ``Discord\Parts\Application\Command\Command``
  - ``Discord\Parts\Interactions\Command\Option`` → ``Discord\Parts\Application\Command\Option``
  - ``Discord\Parts\Interactions\Command\Permission`` → ``Discord\Parts\Application\Command\Permission``
  - ``Discord\Parts\Monetization\Entitlement`` → ``Discord\Parts\Application\Entitlement``
  - ``Discord\Parts\Monetization\SKU`` → ``Discord\Parts\Application\SKU``
  - ``Discord\Parts\Monetization\Subscription`` → ``Discord\Parts\SKU\Subscription``
  - ``Discord\Parts\OAuth\ActivityInstance`` → ``Discord\Parts\Application\ActivityInstance\ActivityInstance``
  - ``Discord\Parts\OAuth\ActivityLocation`` → ``Discord\Parts\Application\ActivityInstance\ActivityLocation``
  - ``Discord\Parts\OAuth\Application`` → ``Discord\Parts\Application\Application``
  - ``Discord\Parts\OAuth\ApplicationIdentity`` → ``Discord\Parts\Application\Identity\ApplicationIdentity``
  - ``Discord\Parts\OAuth\ApplicationIdentityProfile`` → ``Discord\Parts\Application\Identity\ApplicationIdentityProfile``
  - ``Discord\Parts\OAuth\ApplicationRoleConnectionMetadata`` → ``Discord\Parts\Application\ApplicationRoleConnectionMetadata``
  - ``Discord\Parts\OAuth\InstallParams`` → ``Discord\Parts\Application\InstallParams``
  - ``Discord\Parts\OAuth\Team`` → ``Discord\Parts\Application\Team\Team``
  - ``Discord\Parts\OAuth\TeamMember`` → ``Discord\Parts\Application\Team\TeamMember``
  - ``Discord\Parts\Thread\Member`` → ``Discord\Parts\Channel\Thread\Member``
  - ``Discord\Parts\Thread\Thread`` → ``Discord\Parts\Channel\Thread\Thread``
  - ``Discord\Parts\Thread\ThreadSearch`` → ``Discord\Parts\Channel\Thread\ThreadSearch``
  - ``Discord\Parts\User\Member`` → ``Discord\Parts\Guild\Member\Member``

4. Native Backed Enums for Discriminators
-----------------------------------------

- **Done on the** ``v11`` **branch:** closed Discord discriminator sets are
  native ``int``-backed enums under ``Discord\Enums``: ``ChannelType``,
  ``VideoQualityMode``, ``SortOrderType``, ``ForumLayoutType``,
  ``InteractionType``, ``InteractionResponseType``, ``ComponentType``,
  ``ApplicationCommandType``, ``ApplicationCommandOptionType``, ``MessageType``,
  ``WebhookType``, ``StickerType`` and ``StickerFormatType``.
- The existing ``int`` class constants (``Channel::TYPE_GUILD_TEXT``,
  ``Option::STRING``, ``Message::TYPE_REPLY``, ...) keep their names and values
  but are now derived from the cases (``= ChannelType::GuildText->value``), and
  the ``Channel::TYPES``, ``Interaction::TYPES``, ``Component::TYPES`` and
  ``ComponentObject::TYPES`` maps are keyed by case values.
- Dispatch helpers: ``ChannelType::classFor()``, ``InteractionType::classFor()``
  and ``ComponentType::classFor()`` resolve a raw ``type`` (``tryFrom()``-based,
  with a safe fallback for unknown values) and are used by the gateway events
  and component/resolved-data hydration. Cases also expose ``partClass()``,
  ``ComponentType::builderClass()`` and ``ChannelType::isThread()`` /
  ``isVoice()`` / ``isPrivate()``.
- ``ChannelBuilder::setType()``, ``CommandBuilder::setType()`` (via
  ``CommandAttributes``) and ``Option::setType()`` accept ``int`` or the enum.
  Raw payload attributes (``$channel->type`` etc.) stay ``int``.
- Use ``ChannelType::tryFrom($channel->type)`` when you want a typed value.

How to Prepare Your Bot Today
=============================

1. **Upgrade your runtime:** Move bots to PHP 8.4, 8.5, or 8.6 so you benefit
   from ``#[\SensitiveParameter]``, ``#[\Override]``, ``#[\NoDiscard]``, and
   continuous PHP 8.6 CI coverage now.
2. **Use current v10 idioms:**

   - Construct objects via ``Factory::part()`` / ``Factory::repository()``
     instead of ``Factory::create()``.
   - Prefer ``$part->save($reason)`` over repository ``save($part)``.
   - Prefer ``Builders/*`` over raw outbound arrays.

3. **Resolve deprecation and ``#[\NoDiscard]`` warnings early:** Fix any
   warnings emitted on PHP 8.4–8.6 in your test suite so a future v11 upgrade
   stays minimal.
