<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\Main;

class Hurt extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "hurt", "Damage 5 hearts");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        if (!$this->pl->hasOp($sender)) {
            $this->sendMessage($sender, "No perms");
            return;
        }
        $sender->setHealth($sender->getHealth() - 5);
        $this->sendMessage($sender, "§cDamaged §e5 hearts §csuccessfully!");
    }

}