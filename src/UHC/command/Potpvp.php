<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\Main;

class Potpvp extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'potpvp', "Warp to pot pvp arena");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player or isset($args[0])) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        if ($sender->getWorld()->getDisplayName() === Main::DEFAULT_WORLD) {
            $this->pl->getManager()->joinPotPvP($sender);
        } else {
            $this->sendMessage($sender, "§cYou need to be in hub for that.");
        }
    }

}