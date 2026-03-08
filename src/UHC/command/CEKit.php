<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\Main;

class CEKit extends BaseCommand
{
    /**
     * Servers constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'cekit', 'Customize CEPVP kit', '/cekit', ["ce"]);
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
        if ($sender->getWorld()->getDisplayName() !== Main::DEFAULT_WORLD) {
            $this->sendMessage($sender, "§4[Error] §c> You can't use this command here!");
            return;
        }
        $this->formFunc->sendCEKitMenu($sender);
    }
}