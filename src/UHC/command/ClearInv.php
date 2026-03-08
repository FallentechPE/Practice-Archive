<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use UHC\Main;

class ClearInv extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'clearinventory', 'Clear your inventory', '', ['ci', 'clearinv']);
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
        if (!isset($this->pl->gandalf->edit[$sender->getName()]) and !$this->pl->hasOp($sender)) {
            $this->sendMessage($sender, "§4[Error]§c No permission!");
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
            if ($user->getPlayer()->getGamemode() == 3) {
                $this->sendMessage($sender, "§4[Error]§c Player in spec mode!");
                return;
            }
            $user->getPlayer()->getInventory()->clearAll();
            $user->getPlayer()->getArmorInventory()->clearAll();
            $user->getPlayer()->getCursorInventory()->clearAll();
            $user->getPlayer()->getCraftingGrid()->clearAll();
            $this->sendMessage($user->getPlayer(), TextFormat::AQUA . "Your inventory was cleared by §a{$sender->getName()}!");
        } else {
            if ($sender->getGamemode()->id() == 3) {
                $this->sendMessage($sender, "§4[Error]§c You're in spec mode!");
                return;
            }
            $sender->getInventory()->clearAll();
            $sender->getArmorInventory()->clearAll();
            $sender->getCursorInventory()->clearAll();
            $sender->getCraftingGrid()->clearAll();
            $this->sendMessage($sender, TextFormat::AQUA . "Your inventory was cleared!");
        }
    }

}