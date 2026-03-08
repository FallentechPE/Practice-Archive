<?php


namespace UHC\command\duels;


use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use UHC\command\BaseCommand;
use UHC\Main;

class Duel extends BaseCommand
{

    /**
     * Duel constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'duel', 'Join Duel Queue', '', ['duels']);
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
        if ($sender->getWorld()->getDisplayName() == Main::DEFAULT_WORLD) {
            if (!isset($args[0])) {
                $this->formFunc->sendDuelTypeMenu($sender);
            } else {
                $arg = strtolower($args[0]);
                if ($arg == 'invite' or $arg == 'inv' or $arg == 'req' or $arg == 'request') {
                    if (isset($args[1])) {
                        $playerName = strtolower($args[1]);
                        if (!($player = $this->pl->getServer()->getPlayerByPrefix($playerName)) instanceof Player) {
                            $this->sendMessage($sender, "§4[Error]§c That player isnt online!");
                            return;
                        }
                        if ($player->getName() === $sender->getName()) {
                            $this->sendMessage($sender, "§4[Error]§c You cannot invite yourself!");
                            return;
                        }
                        $name = $player->getName();
                        if (($user = $this->pl->getUserManager()->getOnlineUser($name)) !== null) {
                            if ($user->getArena() !== null) {
                                $this->sendMessage($sender, "§4[Error]§c $name is in an arena right now!");
                            } else $this->formFunc->sendDuelInviteTypeMenu($sender, $name);
                        } else {
                            $this->sendMessage($sender, "§4[Error]§c That player isnt online!");
                        }
                    } else $this->formFunc->sendDuelInviteMenu($sender);
                } elseif ($arg == 'accept') {
                    $user1 = $this->um->getOnlineUser($sender->getName());
                    if ($user1->getArena() != null) {
                        $this->sendMessage($sender, "§4[Error]§c You are in an arena now!");
                        return;
                    }
                    if ($this->pl->getManager()->isInQueue($sender)) {
                        $this->sendMessage($sender, "§4[Error]§c You are in a queue!");
                        return;
                    }
                    if (!isset($this->pl->duelinv[$sender->getName()])) {
                        $this->sendMessage($sender, "§4[Error]§c You havent received any duel requests!");
                        return;
                    }
                    $dueler = $this->pl->duelinv[$sender->getName()]["dueler"];
                    $player = $this->pl->getServer()->getPlayerByPrefix($dueler);
                    if (!$player instanceof Player) {
                        $this->sendMessage($sender, "§4[Error]§c Player not online anymore!");
                        unset($this->pl->duelinv[$sender->getName()]);
                        return;
                    }
                    $user = $this->um->getOnlineUser($dueler);
                    if ($user->getArena() != null) {
                        $this->sendMessage($sender, "§4[Error]§c Player is in an arena now!");
                        unset($this->pl->duelinv[$sender->getName()]);
                        return;
                    }
                    if ($this->pl->getManager()->isInQueue($player)) {
                        $this->sendMessage($sender, "§4[Error]§c Player is in a queue!");
                        unset($this->pl->duelinv[$sender->getName()]);
                        return;
                    }
                    $time = $this->pl->duelinv[$sender->getName()]["time"];
                    if (time() > $time) {
                        $this->sendMessage($sender, "§4[Error]§c Invitation expired!");
                        unset($this->pl->duelinv[$sender->getName()]);
                        return;
                    }
                    $type = $this->pl->duelinv[$sender->getName()]["type"];
                    $this->sendMessage($sender, "§eAdding to §6$type §eduel queue...");
                    $this->sendMessage($player, "§eInvitation accepted, Adding to §6$type §eduel queue...");
                    unset($this->pl->duelinv[$sender->getName()]);
                    $this->pl->getManager()->joinDuelQueueInvite($sender, $player, $type);
                } elseif ($arg == 'deny') {
                    if (!isset($this->pl->duelinv[$sender->getName()])) {
                        $this->sendMessage($sender, "§4[Error]§c You havent received any duel requests!");
                        return;
                    }
                    $dueler = $this->pl->duelinv[$sender->getName()]["dueler"];
                    $type = $this->pl->duelinv[$sender->getName()]["type"];
                    $player = $this->pl->getServer()->getPlayerByPrefix($dueler);
                    $this->sendMessage($sender, "§4[Error]§c §6$type §cDuel request denied!");
                    if ($player instanceof Player) {
                        $this->sendMessage($player, "§4[Error]§c §6$type §cDuel request denied by §a{$sender->getName()}!");
                    }
                    unset($this->pl->duelinv[$sender->getName()]);
                } elseif ($arg == 'combo' || $arg == 'nodebuff' || $arg == 'gapple' || $arg == 'classic') {
                    $this->pl->getManager()->joinDuelQueue($sender, $arg);
                } else {
                    $this->sendMessage($sender, "Usage: /duel | /duel invite | /duel <accept|deny>");
                }
            }
        } else {
            $this->sendMessage($sender, "§cYou need to be in hub for that.");
        }
    }
}