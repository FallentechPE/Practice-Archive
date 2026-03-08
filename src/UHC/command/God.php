<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\Main;

class God extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'god');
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
        if (!$this->pl->staffapi->isHardStaff($sender->getName()) && !isset($this->pl->gandalf->edit[$sender->getName()])) {
            $this->sendMessage($sender, "§4[Error]§c No permission!");
            return;
        }
        if ($this->pl->isInCombat($sender)) {
            $this->sendMessage($sender, "§cCant use in combat");
            return;
        }
        if (isset($args[0])) {
            if (!$this->pl->isTrusted($sender->getName())) {
                $this->sendMessage($sender, "§4[Error]§c No permission!");
                return;
            }
            $player = strtolower($args[0]);
            if (($user = $this->um->getOnlineUser($player)) === null) {
                $this->sendMessage($sender, "§4[Error]§c That player is not online!");
                return;
            }
            if (isset($this->pl->god[$player])) {
                unset($this->pl->god[$player]);
                $this->sendMessage($user->getPlayer(), "§eYou're not in God mode anymore!");
                $this->sendMessage($sender, "§a{$user->getName()} §eis not in God mode anymore!");
                return;
            }
            $this->pl->god[$player] = $player;
            $this->sendMessage($user->getPlayer(), "§eYou're now in God mode!");
            $this->sendMessage($sender, "§a{$user->getName()} §eis now in God mode!");
        } else {
            if (isset($this->pl->god[$sender->getName()])) {
                unset($this->pl->god[$sender->getName()]);
                $this->sendMessage($sender, "§eYou're not in God mode anymore!");
                return;
            }
            $this->pl->god[$sender->getName()] = $sender->getName();
            $this->sendMessage($sender, "§eYou're now in God mode!");
        }
    }

}