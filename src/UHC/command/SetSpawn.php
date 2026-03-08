<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use UHC\Main;

class SetSpawn extends BaseCommand
{

    /**
     * SetSpawn constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'setspawn', 'Set worlds spawn');
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$this->pl->hasOp($sender)) {
            $this->sendMessage($sender, "§4[Error]§c No permission!");
            return;
        }
        if (isset($args[0]) or !$sender instanceof Player) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        $sender->getWorld()->setSpawnLocation($sender->getPosition());
        $sender->getServer()->getWorldManager()->setDefaultWorld($sender->getWorld());
        $this->sendMessage($sender, TextFormat::YELLOW . "Server's spawn point changed!");
    }

}