<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\Main;

class Parkour extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "parkour", "Give title at winning parkour", "<player>");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if ($sender instanceof Player) {
            $this->sendMessage($sender, "No permission");
            return;
        }
        if (!isset($args[0])) {
            $this->sendMessage($sender, "Usage: /parkour <player>");
            return;
        }
        $playerName = strtolower($args[0]);
        $player = $this->pl->getServer()->getPlayerByPrefix($playerName);
        if (!$player instanceof Player) {
            $this->sendMessage($sender, "Error: Player not online!");
        } else {
            if (!$this->pl->getTitle()->add($playerName, 0)) {
                $this->sendMessage($player, "§cYou have already claimed that reward!");
            }
            $this->pl->teleportToSpawn($player);
        }

    }

}