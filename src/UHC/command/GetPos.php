<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use UHC\Main;

class GetPos extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'getpos');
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
        if (!isset($this->pl->gandalf->edit[$sender->getName()]) and !$this->pl->hasOp($sender)) {
            $this->sendMessage($sender, "§4[Error]§c No permission!");
            return;
        }
        if (isset($args[0])) {
            $playerName = strtolower($args[0]);
            if (!($player = $this->pl->getServer()->getPlayerByPrefix($playerName)) instanceof Player) {
                $this->sendMessage($sender, "§4[Error]§c Player not online!");
                return;
            }
            $this->sendMessage($sender, TextFormat::GREEN . "{$player->getName()}" . TextFormat::GRAY . " is in world: " . TextFormat::AQUA . $player->getWorld()->getDisplayName() . "\n" . TextFormat::GREEN . "Coordinates: " . TextFormat::YELLOW . "X: " . TextFormat::AQUA . $player->getPosition()->getFloorX() . TextFormat::GREEN . ", " . TextFormat::YELLOW . "Y: " . TextFormat::AQUA . $player->getPosition()->getFloorY() . TextFormat::GREEN . ", " . TextFormat::YELLOW . "Z: " . TextFormat::AQUA . $player->getPosition()->getFloorZ());
            return;
        }

        $this->sendMessage($sender, TextFormat::GREEN . "You're" . TextFormat::GRAY . " in world: " . TextFormat::AQUA . $sender->getWorld()->getDisplayName() . "\n" . TextFormat::GREEN . "Coordinates: " . TextFormat::YELLOW . "X: " . TextFormat::AQUA . $sender->getPosition()->getFloorX() . TextFormat::GREEN . ", " . TextFormat::YELLOW . "Y: " . TextFormat::AQUA . $sender->getPosition()->getFloorY() . TextFormat::GREEN . ", " . TextFormat::YELLOW . "Z: " . TextFormat::AQUA . $sender->getPosition()->getFloorZ());

    }
}