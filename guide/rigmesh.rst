===================
Rigmesh integration
===================

DiscordPHP remains PHP ``^8.1.2`` with no required `Rigmesh <https://github.com/Valgorithms/rigmesh>`_ dependencies. All three integration points below are opt-in and introduce no breaking changes.

Voice audio bridge and offload (PHP 8.3+)
=========================================

`DiscordPHP-Voice <https://github.com/discord-php/DiscordPHP-Voice>`_ ships a zero-dependency, PHP 8.3+-compatible Rigmesh layer under ``Discord\Voice\Rigmesh\*`` and the ``IntegratesRigmesh`` trait on ``VoiceClient``. It talks to a local Rigmesh daemon over loopback ``rigmesh.ipc.v1`` (``127.0.0.1``).

.. code:: php

   use Discord\Voice\Rigmesh\RigmeshIpcClient;
   use Discord\Voice\Rigmesh\RigmeshVoiceOffload;
   use Discord\Voice\VoiceClient;

   $ipc = new RigmeshIpcClient(loop: $discord->getLoop());
   $offload = new RigmeshVoiceOffload(
       ipcClient: $ipc,
       loop: $discord->getLoop(),
       logger: $discord->getLogger(),
   );

   $discord->voice->joinChannel($channel, deaf: false)->then(function (VoiceClient $vc) use ($ipc, $offload): void {
       $vc->playRigmeshDevice('virt-stream-out', $ipc);
       $vc->bridgeToRigmesh(fn (string $userId, int $ssrc): ?string => 'virt-chat', $ipc);
       $vc->playFileWithRigmeshOffload('/path/to/track.mp3', offload: $offload);
       $vc->playRigmeshTts('Hello from Rigmesh.', localFallback: static function (): void {
           // Fall back to local TTS when the local Rigmesh node is offline.
       }, offload: $offload);
   });

See the full `DiscordPHP-Voice Rigmesh guide <https://github.com/discord-php/DiscordPHP-Voice/blob/main/docs/RIGMESH.md>`_ for mix-minus options, bounded backpressure, and in-process PHP 8.6+ mixer setup (``valgorithms/rigmesh-audio``).

Distributed RAM repository cache (PHP 8.6+)
===========================================

Bots running PHP 8.6+ can optionally install ``valgorithms/rigmesh-ram`` and pass ``RigmeshRamCache`` via ``CacheConfig`` as the ``cache`` option. Set ``compress: false`` to avoid double-compressing data because ``RigmeshRamCache`` compresses pages internally via ``PageCodec``:

.. code:: php

   use Discord\Discord;
   use Discord\Helpers\CacheConfig;
   use Valgorithms\Rigmesh\Ram\Cache\RigmeshRamCache;

   $cache = new RigmeshRamCache($pool, namespace: 'discordphp');

   $discord = new Discord([
       'token' => getenv('DISCORD_TOKEN'),
       'cache' => new CacheConfig($cache, compress: false, sweep: false),
   ]);

Multi-host shard coordination (PHP 8.6+)
========================================

Bots running PHP 8.6+ across multiple hosts can optionally install ``valgorithms/rigmesh-discord`` and use ``Valgorithms\Rigmesh\Discord\Sharding\RigmeshShardCoordinator`` to coordinate shard ownership, health, and rolling restarts alongside DiscordPHP's existing ``shardId`` and ``shardCount`` options without changing DiscordPHP core.

Security and compatibility
==========================

- DiscordPHP core stays PHP ``^8.1.2`` with zero Rigmesh hard dependencies.
- Local IPC discovery (``rigmesh.ipc.v1``) restricts connections to loopback (``127.0.0.1``) and rejects symlinks and path traversal.
- Voice offload calls are bounded and fail soft when the local Rigmesh node is offline or times out.
