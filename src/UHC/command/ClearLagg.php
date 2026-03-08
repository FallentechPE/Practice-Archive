<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\Main;

class ClearLagg extends BaseCommand
{

    /**
     * Clearlagg constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'clearlagg', 'Clear all entities', 'count', ['cl']);
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!($this->pl->hasOp($sender))) {
            $sender->sendMessage("Insufficient permissions");
            return;
        }
        if ($sender instanceof Player && strtolower($sender->getName()) != 'infern101') {
            $sender->sendMessage("Insufficient permissions");
            return;
        }
        if (isset($args[0])) {
            if (strtolower($args[0]) == 'count') {
                $count = $this->pl->getEvFunctions()->getEntityCount();
                $this->sendMessage($sender, 'Count: §e' . $count[0] . ' Humans, ' . $count[1] . ' Mobs and ' . $count[2] . ' Entities.');
                return;
            }
            if (strtolower($args[0]) == 'precise') {
                $arr = $this->pl->getEvFunctions()->getPreciseEntityCount();
                $this->sendMessage($sender, 'Precise Entity Count (human not included) -');
                foreach ($arr as $key => $count) {
                    $sender->sendMessage("§a" . ucfirst($key) . " §f=> §c$count");
                }
                return;
            }
            if (strtolower($args[0]) == 'item') {
                $arr = $this->pl->getEvFunctions()->getItemEntityCount();
                $this->sendMessage($sender, 'Item Entity Count -');
                foreach ($arr as $key => $count) {
                    $sender->sendMessage("§a$key §f=> §c$count");
                }
                return;
            }
            if (strtolower($args[0]) == 'clearall') {
                $sender->sendMessage("Removed " . ($d = $this->pl->getEvFunctions()->removeMobs()) . " mob" . ($d == 1 ? "" : "s") . " and " . ($d = $this->pl->getEvFunctions()->removeEntities()) . " entit" . ($d == 1 ? "y" : "ies") . ".");
            }
        } else {
            $this->sendMessage($sender, "/cl <item | precise | count | clearall>");
        }
    }

}