<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\Main;

class Profile extends BaseCommand
{

    /**
     * Profile constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "profile", "See someone's profile");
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
        if ($sender->getWorld()->getDisplayName() != Main::DEFAULT_WORLD) {
            $this->sendMessage($sender, "You can use this command only at hub.");
            return;
        }
        if (isset($args[0])) {
            $playerName = $args[0];
            if (($player = $this->pl->getServer()->getPlayerByPrefix($playerName)) === null) {
                if ($this->um->getUser($playerName) === null) {
                    $this->sendMessage($sender, "§4[Error]§c That player never connected!");
                    return;
                }
            } else $playerName = $player->getName();
            $this->formFunc->sendProfileView($sender, $playerName);
        } else {
            $this->formFunc->sendProfileMenu($sender);
        }
    }

}