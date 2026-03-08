<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\Main;

class Titles extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "titles", "Title UI", "", ['title']);
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     * @return void
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        $this->formFunc->sendTitleMenu($sender);
    }

}