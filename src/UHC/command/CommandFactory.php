<?php


namespace UHC\command;

use UHC\command\duels\AddDuel;
use UHC\command\duels\Duel;
use UHC\command\warps\Spawn;
use UHC\command\warps\World;
use UHC\Main;

final class CommandFactory
{

    public const COMMAND_CLASSES = [
        Pref::class,
        AutoSprintList::class,
        AutoSprint::class,
        Reply::class,
        Tell::class,
        AddDuel::class,
        Duel::class,
        Gamemode::class,
        Timeplayed::class,
        Profile::class,
        Servers::class,
        ReKit::class,
        Potpvp::class,
        Hurt::class,
        Vanish::class,
        God::class,
        Parkour::class,
        Titles::class,
        ClearLagg::class,
        Broadcast::class,
        ClearInv::class,
        Top::class,
        ItemCommand::class,
        SetSpawn::class,
        World::class,
        GetPos::class,
        Spawn::class,
        World::class,
        CEKit::class,
        Cepvp::class
    ];

    /** @var Main $plugin */
    private Main $plugin;

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
    }

    public function init(): void
    {
        $commands = [];
        foreach (self::COMMAND_CLASSES as $commandClass) {
            $commands[] = new $commandClass($this->plugin);
        }
        $this->plugin->getServer()->getCommandMap()->registerAll('UHC-Core', $commands);
        $this->plugin->getServer()->getLogger()->info("§f=> §eRegistered §d" . count($commands) . " §ecommands! §f<=");
    }

}