<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\Main;

class AutoSprint extends BaseCommand
{

    /**
     * AutoSprint constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "autosprint", "Toggle auto sprint", "", ['as', 'ts', 'togglesprint']);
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
        $name = $sender->getName();
        if (isset($this->pl->autosprint[$name])) {
            $this->sendMessage($sender, "§cDisabling Auto-Sprint mode...");
            $sender->setSprinting(false);
            unset($this->pl->autosprint[$name]);
        } else {
            $this->sendMessage($sender, "§eEnabling Auto-Sprint mode...");
            $sender->setSprinting();
            $this->pl->autosprint[$name] = true;
        }
    }

}