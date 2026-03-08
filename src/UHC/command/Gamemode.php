<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\Main;

class Gamemode extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "gamemode", "Gamemode");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player) {
            $this->sendMessage($sender, "Run cmd in game");
            return;
        }
        if (!isset($this->pl->gandalf->edit[$sender->getName()]) and !$this->pl->hasOp($sender)) {
            $this->sendMessage($sender, "No permission");
            return;
        }
        if (count($args) === 0) {
            $this->sendMessage($sender, "Usage: /gamemode <mode>");
            return;
        }
        $gameMode = \pocketmine\player\GameMode::fromString($args[0]);
        if ($gameMode === -1) {
            $this->sendMessage($sender, "Unknown game mode");
            return;
        }
        if ($this->pl->isInCombat($sender)) {
            $this->sendMessage($sender, "You're in combat!");
            return;
        }
        $sender->setGamemode($gameMode);
        $this->sendMessage($sender, "Gamemode changed to {$gameMode->getEnglishName()}!");
    }

}