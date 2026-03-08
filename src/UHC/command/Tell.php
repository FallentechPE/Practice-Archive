<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\console\ConsoleCommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat as TF;
use UHC\Main;

class Tell extends BaseCommand
{

    /**
     * Tell constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'tell', 'Send PM to a player', '[player] <msg>', ['whisper', 'm', 'msg', 'pm', 'dm']);
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player and !$sender instanceof ConsoleCommandSender) {
            return;
        }
        if (!isset($args[0]) || !isset($args[1])) {
            $this->sendMessage($sender, "§cUsage: /tell <player> <message>");
            return;
        }
        $player = $this->pl->getServer()->getPlayerByPrefix(strtolower($args[0]));
        if ($player === null) {
            $this->sendMessage($sender, "§4[Error]§c That player is not online!");
            return;
        }
        if (strtolower($sender->getName()) == strtolower($player->getName())) {
            $this->sendMessage($sender, "§4[Error]§c You cannot private message to yourself!");
            return;
        }
        if ($player->isInvisible()) {
            $this->sendMessage($sender, "§4[Error]§c That player is vanished!");
            return;
        }
        if ($sender instanceof ConsoleCommandSender) $dname = "CONSOLE";
        else $dname = $sender->getDisplayName();
        $common = $this->pl->getServer()->getPluginManager()->getPlugin("Common");
        array_shift($args);
        $msg = implode(" ", $args);
        $msg = TF::clean($msg);
        $sender->sendMessage("§a➼§e[me -> {$player->getDisplayName()}] §r$msg");
        $player->sendMessage("§a➼§e[$dname -> me] §r$msg");
		$blocked = ["console", "infern101", "dr derpwhiskers", "joshy3282"];
        if (!in_array(strtolower($sender->getName()), $blocked) and !in_array(strtolower($player), $blocked)) {
            $seepms = $common->seepms;
            foreach ($seepms as $playerName) {
                if (strtolower($sender->getName()) != $playerName and strtolower($player->getName()) != $playerName) {
                    if (($user2 = $this->um->getOnlineUser($playerName)) !== null) {
                        $user2->getPlayer()->sendMessage("§a➼§e[$dname -> {$player->getDisplayName()}] §r$msg");
                    }
                }
            }
        }
        $this->pl->reply[strtolower($player->getName())] = strtolower($sender->getName());
        $this->pl->reply[strtolower($sender->getName())] = strtolower($player->getName());
    }
}