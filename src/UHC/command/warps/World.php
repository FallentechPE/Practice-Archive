<?php


namespace UHC\command\warps;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use UHC\command\BaseCommand;
use UHC\Main;

class World extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'world', 'Teleport to a world', '<world name>');
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     * @return void
     */
	public function execute(CommandSender $sender, string $commandLabel, array $args): void
	{
		if (!$this->plugin->hasOp($sender)) {
			$sender->sendMessage("§4[Error]§c No permission!");
			return;
		}
		if (!isset($args[0]) or !$sender instanceof Player) {
			$sender->sendMessage("§4[Error]§c /world <world name>");
			return;
		}
		if (!$this->plugin->getServer()->getWorldManager()->isWorldGenerated($args[0])) {
			$this->sendMessage($sender, "§4[Error]§c World doesn't exist");
			return;
		} elseif (!$this->plugin->getServer()->getWorldManager()->isWorldLoaded($args[0])) {
			$this->sendMessage($sender, "§eWorld is not loaded yet. Loading now...");
			if (!$this->plugin->getServer()->getWorldManager()->loadWorld($args[0], true)) {
				$this->sendMessage($sender, "§4[Error]§c The world couldn't be loaded");
				return;
			}
		}
		$sender->teleport($this->plugin->getServer()->getWorldManager()->getWorldByName($args[0])->getSpawnLocation());
		$this->sendMessage($sender, TextFormat::YELLOW . "Teleporting to world $args[0]...");
	}

}