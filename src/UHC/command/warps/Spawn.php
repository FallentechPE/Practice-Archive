<?php


namespace UHC\command\warps;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\command\BaseCommand;
use UHC\duel\DuelArena;
use UHC\Main;

class Spawn extends BaseCommand
{

    /**
     * Spawn constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "spawn", "Teleport to spawn", "", ['hub', 'lobby']);
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (isset($args[0])) {
            if (!$sender->hasPermission("core.staff") and !$this->pl->staffapi->isSoftStaff($sender->getName())) {
                $this->sendMessage($sender, "§6Usage: /spawn");
                return;
            }
            if (!isset($args[1])) {
                $this->sendMessage($sender, "§6Usage: /spawn <player> <reason>");
                return;
            }
            $playerName = strtolower($args[0]);
            if (!($player = $this->pl->getServer()->getPlayerByPrefix($playerName)) instanceof Player) {
                $this->sendMessage($sender, "§4[Error]§c Player not online!");
                return;
            }
            if ($this->pl->staffapi->isSoftStaff($player->getName())) {
                $this->sendMessage($sender, "§4[Error]§c Cant force spawn a fellow staff member!");
                return;
            }
            array_shift($args);
            $reason = implode(" ", $args);
            $reason = trim($reason, "'");
            if (strlen($reason) < 4) {
                $this->sendMessage($sender, "§4[Error]§c> Please write a reason more than 4 letters!");
                return;
            }
            $player->teleport($this->pl->getServer()->getWorldManager()->getDefaultWorld()->getSpawnLocation());
            $this->sendMessage($player, "§cYou have been teleported to §aSpawn §cby a staff member for reason §f- `$reason`");
            $this->sendMessage($sender, "§eTeleported §a{$player->getName()} §eto spawn successfully!");
        } else {
            if (!$sender instanceof Player) {
                $this->sendUsage($sender, $commandLabel);
                return;
            }
            if (($left = $this->pl->isInCombat($sender))) {
                $this->sendMessage($sender, "§cYou cant run this command while in combat. §eWait §b$left secs §eto run this command!");
                return;
            }
            if ($this->pl->getManager()->getPlayerArena($sender) instanceof DuelArena) {
                $this->sendMessage($sender, "§cYou cant run this command while in Duels.");
                return;
            }
            $this->sendMessage($sender, "§eWarping to Spawn...");
            $sender->teleport($this->pl->getServer()->getWorldManager()->getDefaultWorld()->getSpawnLocation());
            $sender->getEffects()->clear();
            $this->sendMessage($sender, "§eWarp successfull!");
        }
    }

}