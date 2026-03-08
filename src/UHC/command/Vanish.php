<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use UHC\Main;

class Vanish extends BaseCommand
{
    /**
     * Vanish constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'vanish');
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
        if (isset($args[0])) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
        $srank = $this->pl->staffapi->getStaffRank($sender->getName());
        $builders = ["Builder", "Head-Builder"];
        if (!$this->pl->staffapi->isSoftStaff($sender->getName()) and !in_array($srank, $builders)) {
            $this->sendMessage($sender, "§4[Error]§c No permission!");
            return;
        }
        if ($sender->isInvisible()) {
            $sender->setInvisible(false);
            $sender->setNameTagVisible(false);
        } else {
            $sender->setInvisible();
            $sender->setNameTagVisible();
        }
        $this->sendMessage($sender, TextFormat::YELLOW . "You're now " . ($sender->isInvisible() ? "vanished" : "visible"));
    }

}