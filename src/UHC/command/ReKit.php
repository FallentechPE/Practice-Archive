<?php


namespace UHC\command;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\Main;

class ReKit extends BaseCommand
{

    /**
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "rekit", "Give potpvp kit again");
    }

    /**
     * @param CommandSender $sender
     * @param string $commandLabel
     * @param array $args
     * @return void
     */
    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$sender instanceof Player and isset($args[0])) {
            $this->sendUsage($sender, $commandLabel);
            return;
        }
		if ($this->pl->staffapi->isHardStaff($sender->getName()) && isset($args[0])) {
			$player = $this->pl->getServer()->getPlayerByPrefix($args[0]);
			if ($player !== null) {
				$this->pl->getManager()->clearInv($player);
				$this->pl->getManager()->setPotKit($player);
			}
			return;
		}
        if (!(isset($this->pl->potpvp[$sender->getName()]) or isset($this->pl->cepvp[$sender->getName()]))) {
            $this->sendMessage($sender, "You must be in potpvp or cepvp arena to use this.");
        } else {
            if (($left = $this->pl->isInCombat($sender))) {
                $this->sendMessage($sender, "§cYou cant run this command while in combat. §eWait §b$left secs §eto run this command!");
                return;
            }
            if (isset($this->pl->rekit[$sender->getName()])) {
                $time = $this->pl->rekit[$sender->getName()];
                $max = 30;
                if (($left = time() - $time) < $max) {
                    $this->sendMessage($sender, "§cYou cant run this command for another §b" . ($max - $left) . " secs!");
                    return;
                }
            }
            $this->pl->rekit[$sender->getName()] = time();
            $this->pl->getManager()->clearInv($sender);
            if(isset($this->pl->potpvp[$sender->getName()])) {
                $this->pl->getManager()->setPotKit($sender);
            }elseif (isset($this->pl->cepvp[$sender->getName()])){
                $this->pl->getManager()->setCeKit($sender);
            }
            $this->sendMessage($sender, "§aKit Set succesfully!");
        }
    }

}