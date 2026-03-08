<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use UHC\Main;

class Top extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'top');
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (isset($args[0]) or !$sender instanceof Player) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        if (!$this->pl->hasOp($sender)) {
            $this->sendMessage($sender, "ยง4[Error]ยงc No permission!");
            return;
        }
        $this->sendMessage($sender, TextFormat::YELLOW . "Teleporting...");
        $sender->teleport($sender->getPosition()->add(0, $sender->getWorld()->getHighestBlockAt($sender->getPosition()->getFloorX(), $sender->getPosition()->getFloorZ()) + 1, 0));
    }
}