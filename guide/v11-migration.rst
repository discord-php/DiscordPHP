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
    ``Factory::part()``, ``Factory::create()``, and ``Factory::repository()``.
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

- **Asymmetric visibility (PHP 8.4):** Replace read-only internal conventions on
  runtime properties (such as client/HTTP references and ``$created`` state) with
  ``public private(set)`` where appropriate.
- **Immutable builder cloning (PHP 8.5 ``clone($obj, [...])``):** Simplify
  immutable ``Builder`` and payload-copy helpers.
- **Async Promise composition (PHP 8.5 ``|>`` pipe & PHP 8.6 Partial Function
  Application):** Streamline ReactPHP ``->then(...)`` pipelines and internal
  data-transformation helpers without deeply nested closures.
- **Property hooks evaluation (PHP 8.4):** Evaluate replacing hot-path magic
  ``__get()`` / ``__set()`` accessors selectively **without** breaking ``Part``'s
  dynamic ``$fillable`` / ``$attributes`` payload model.
- **Native standard-library replacements:** Use ``Uri\Rfc3986\Uri`` /
  ``Uri\WhatWg\Url`` (PHP 8.5), ``clamp()`` (PHP 8.6), and
  ``array_first()`` / ``array_last()`` / ``array_find()`` (PHP 8.4–8.5)
  unconditionally instead of fallback loops.
- **Lazy object hydration (PHP 8.4 ``ReflectionClass::newLazyGhost()``):**
  Benchmark and consider lazy-hydrating heavy ``Guild`` child repositories
  (``members``, ``channels``, ``roles``, ``emojis``, ``stickers``, ``threads``,
  ``scheduled_events``) to reduce memory and startup latency on large bots.

3. Removal of Deprecated v10 Surfaces
-------------------------------------

- Remove methods and classes marked ``@deprecated`` / ``#[\Deprecated]`` across
  v10, including:

  - Legacy ``Discord\Voice\Old*`` classes (replaced by
    ``discord-php-helpers/voice`` and ``VoiceGroupCrypto``).
  - ``Factory::create()`` (use ``Factory::part()`` or
    ``Factory::repository()``).
  - Deprecated packet-level encryption parameters on ``VoicePacket``.

- Audit and retire compatibility ``class_alias()`` shims recorded at the end of
  ``src/Discord/functions.php`` once v10 consumers have migrated.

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
