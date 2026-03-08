<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;
use UHC\Main;

class AutoSprintList extends BaseCommand
{

    /**
     * AutoSprintList constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "aslist", "List of auto sprinters");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$this->pl->staffapi->isSoftStaff($sender->getName())) {
            $this->sendMessage($sender, "No permission!");
            return;
        }
        if (isset($args[0])) {
            $this->sendMessage($sender, "§cUsage: /$commandLabel");
            return;
        }
        $sender->sendMessage(Main::PREFIX . "Current Auto Sprint List:" . "\n" . TextFormat::WHITE . implode(", ", array_keys($this->pl->autosprint)));
    }

}