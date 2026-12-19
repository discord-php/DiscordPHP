===========================
Interactive shell (ReactSh)
===========================

`ReactSh <https://github.com/discord-php/reactsh>`_ is a REPL that runs inside your bot's event loop. You type PHP at a ``>>`` prompt in the bot's terminal, while the bot stays connected and keeps handling events.

.. code:: sh

   composer require discord-php/reactsh

Add it to a bot
===============

.. code:: php

   use Discord\Discord;
   use Monolog\Level;
   use Monolog\Logger;
   use React\Sh\Shell;
   use React\Sh\StdioHandler;

   $shell = new Shell(); // shares the global loop that Discord runs on
   $logger = new Logger('bot', [new StdioHandler($shell->getStdio(), Level::Info)]);

   $discord = new Discord([
       'token' => getenv('DISCORD_TOKEN'),
       'logger' => $logger, // log lines print above the prompt instead of through it
   ]);

   $discord->on('init', function (Discord $discord) use ($shell) {
       $shell->setScope(get_defined_vars()); // $discord is now a variable at the prompt
   });

   $discord->run();

Use the prompt
==============

Each line is one PHP expression. Assignments are kept, ``$_`` holds the last result, and class names need their full namespace. Put ``await`` in front of anything that returns a promise to print what it resolves to, without blocking the bot.

.. code:: php

   >> $discord->guilds->count()
   >> $channel = $discord->getChannel('123456789012345678')
   >> await $channel->sendMessage('Hello from the terminal')
   >> await $_->react('👋')

``ls`` lists the variables in scope, ``clear`` or ``cls`` clears the screen, and ``exit`` stops the bot. The repository's `examples <https://github.com/discord-php/reactsh/tree/master/examples>`_ cover DiscordPHP, DiscordPHP-Http and DiscordPHP-Voice.

The prompt runs whatever you type with the bot's token and permissions, so only use it in a terminal you control.
