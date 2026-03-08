<?php

namespace UHC\command\duels;

use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use UHC\command\BaseCommand;
use UHC\Main;

class AddDuel extends BaseCommand
{

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "addduel", "add duel arena", "<arena name> <builder name>");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!isset($args[1]) or !$sender instanceof Player) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        if (!in_array(strtolower($sender->getName()), ["console", "infern101", "dr derpwhiskers", "joshy3282"])) {
            $this->sendMessage($sender, "§4[Error]§c No permission!");
            return;
        }
        if ($sender->getWorld()->getDisplayName() !== "PvP") {
            $this->sendMessage($sender, "§4[Error]§c Add in PvP world!");
            return;
        }
        foreach (glob($this->pl->getDataFolder() . "DuelArenas/*.yml") as $file) {
            $arena = basename($file, ".yml");
            if ($args[0] == $arena) {
                $sender->sendMessage(TextFormat::RED . "Arena Exists");
                return;
            }
        }
        $am = $this->pl->getManager()->getDuelArenaManager();
        $am->setDuelArena($sender, $args[0], $args[1]);
    }

}
