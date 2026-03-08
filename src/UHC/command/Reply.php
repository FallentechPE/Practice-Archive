<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\console\ConsoleCommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat as TF;
use UHC\Main;

class Reply extends BaseCommand
{

    /**
     * Reply constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'reply', 'Reply to the last PM', '<msg>', ['r',]);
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
        if (!isset($args[0])) {
            $this->sendMessage($sender, "§cUsage: /r <message>");
            return;
        }
        if (!isset($this->pl->reply[strtolower($sender->getName())])) {
            $this->sendMessage($sender, "§4[Error]§c You don't have anyone to reply!");
            return;
        }
        $player = $this->pl->reply[strtolower($sender->getName())];
        if (($user = $this->um->getOnlineUser($player)) === null) {
            unset($this->pl->reply[strtolower($sender->getName())]);
            unset($this->pl->reply[$player]);
            $this->sendMessage($sender, "§4[Error]§c That player is not online anymore!");
            return;
        }
        if ($user->getPlayer()->isInvisible()) {
            unset($this->pl->reply[strtolower($sender->getName())]);
            unset($this->pl->reply[$player]);
            $this->sendMessage($sender, "§4[Error]§c That player is vanished!");
            return;
        }
        $msg = implode(" ", $args);
        $msg = TF::clean($msg);
        $common = $this->pl->getServer()->getPluginManager()->getPlugin("Common");
        $sender->sendMessage("§a➼§e[me -> {$user->getPlayer()->getDisplayName()}] §r$msg");
        $user->getPlayer()->sendMessage("§a➼§e[{$sender->getDisplayName()} -> me] §r$msg");
		$blocked = ["console", "infern101", "dr derpwhiskers", "joshy3282"];
		if (!in_array(strtolower($sender->getName()), $blocked) and !in_array(strtolower($player), $blocked)) {
            $seepms = $common->seepms;
            foreach ($seepms as $playerName) {
                if (strtolower($sender->getName()) !== $playerName and strtolower($user->getPlayer()->getName()) !== $playerName) {
                    if (($user2 = $this->um->getOnlineUser($playerName)) !== null) {
                        $user2->getPlayer()->sendMessage("§a➼§e[{$sender->getDisplayName()} -> {$user->getPlayer()->getDisplayName()}] §r$msg");
                    }
                }
            }
        }
        $this->pl->reply[strtolower($player)] = strtolower($sender->getName());
        $this->pl->reply[strtolower($sender->getName())] = strtolower($player);
    }

}