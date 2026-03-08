<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;
use UHC\Main;

class Broadcast extends BaseCommand
{

    /**
     * Broadcast constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'broadcast', 'Broadcast on a server', '<message>', ['bcast']);
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$this->pl->hasOp($sender)) {
            $sender->sendMessage("§4[Error]§c No permission!");
            return;
        }
        if (!isset($args[0])) {
            $sender->sendMessage("§cUsage: /bcast <msg>");
            return;
        }
        $this->pl->getServer()->broadcastMessage("§e»>\n" . TextFormat::GOLD . "[FT]»> " . TextFormat::AQUA . implode(" ", $args) . "\n§e»>");
    }
}