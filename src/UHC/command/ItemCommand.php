<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use UHC\Main;
use UHC\util\Utils;

class ItemCommand extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'item', 'Get any item');
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!isset($args[0]) or !$sender instanceof Player) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        if (!isset($this->pl->gandalf->edit[$sender->getName()]) and !$this->pl->hasOp($sender)) {
            $this->sendMessage($sender, "No permission");
            return;
        }
        if (($item = Utils::getItemFromArg($args[0])) === null) {
            $this->sendMessage($sender, "Invalid Item/args specified!");
            return;
        }
        if ($item === VanillaItems::AIR()) {
            $this->sendMessage($sender, "§4[Error]§c Unknown item!");
            return;
        }
        $item->setCount(isset($args[1]) && is_numeric($args[1]) ? $args[1] : $item->getMaxStackSize());
        $sender->getInventory()->setItem($sender->getInventory()->firstEmpty(), $item);
        $this->sendMessage($sender, "§eGiving §c" . $item->getCount() . "§e of §c" . $item->getName());
    }

}