<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\Main;

class Timeplayed extends BaseCommand
{
    /**
     * TimePlayed constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'timeplayed', 'Check your time played', '[player]', ['hours']);
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!isset($args[0])) {
            if (!$sender instanceof Player) {
                $sender->sendMessage("§6- §cTry /timeplayed <player>");
                return;
            }
            $user = $this->um->getOnlineUser($sender->getName());
        } else {
            $player = strtolower($args[0]);
            if (($user = $this->um->getUser($player)) === null) {
                $sender->sendMessage("§4[Error]§c That player never connected!");
                return;
            }
        }
        $this->sendMessage($sender, "§eTime played by §a{$user->getName()} §eon this server: §a{$user->getTimePlayed()}");
    }

}