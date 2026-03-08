<?php

namespace UHC\task;

use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use UHC\duel\DuelArena;
use UHC\Main;
use UHC\Manager;
use UHC\ScoreboardAPI;
use UHC\user\User;

class ScoreboardTask extends Task
{

    /** @var Main */
    private Main $plugin;
    /** @var User */
    public User $player;
    public User $user;
    /** @var Player */
    public Player $p;
    /** @var ScoreboardAPI */
    public ScoreboardAPI $scoreboard;
    /** @var Manager */
    public Manager $man;
    /** @var int */
    public int $i = 14;
    /** @var int */
    public const UPD_TIME = 5;

    /**
     * ScoreboardTask constructor.
     * @param Main $plugin
     * @param User $player
     */
    public function __construct(Main $plugin, User $player)
    {
        $this->plugin = $plugin;
        $this->setPlayer($player);
        $this->man = $plugin->getManager();
        $this->setHandler($plugin->getScheduler()->scheduleRepeatingTask($this, self::UPD_TIME * 20));
    }

    /**
     * @param User $player
     */
    public function setPlayer(User $player): void
    {
        $this->player = $player;
        $this->user = $player;
        $this->p = $player->getPlayer();
    }

    public function onRun(): void
    {
        $user = $this->getPlayer();
        $p = $this->p;
        $user->addSeconds(self::UPD_TIME);
        $this->scoreboard = $user->getScoreboard();
        if ($user->getPref()->scoreboard_enabled) {
            if (!$this->scoreboard->hasScoreboard()) {
                $this->scoreboard->new($this->plugin->sctitle);
            }
            if ($manager = $this->man->isInQueue($p)) {
                $user->addWaitTime(self::UPD_TIME);
                $this->setLine("§3 》 §aIGN: §f" . $p->getName());
                $this->setLine("§3 》 §eQueue: §f" . $manager->getQueueCount() . "§7/§f" . $manager::MAX_PLAYERS);
                $this->setLine("§3 》 §cWaiting: §f" . gmdate("i:s", $this->user->getWaitTime()));
                $this->setLine("§b ➺ §6Do /hud to hide");

                if (($req = $manager->getRequiredPlayers()) > 0) $p->sendTip("§e§l>> §r§a$req §emore players required to start! §e§l<<");
            } elseif (($arena = $user->getArena()) !== null) {
                if ($arena instanceof DuelArena) {
                    if ($arena->inGameStatus) {
                        $pvpstatus = ($arena->pvpStatus) ? "§aON" : "§cOFF";
                        $against = $arena->getAgainst($p->getName());
                        $this->setLine("§3 》 §aMap: §b" . strtoupper($arena->getName()));
                        $this->setLine("§3 》 §aIGN: §f" . $p->getName());
                        if ($against != null) $this->setLine("§3 》 §aAgainst: §f" . $against->getDisplayName());
                        $this->setLine("§3 》 §cPvP: " . $pvpstatus);
                        $this->setLine("§b ➺ §6Do /hud to hide");
                    }
                }
            } else {
                $this->setLine("§3 ✪ §aIGN: §f" . $p->getName());
                $this->setLine("§3 ✪ §ePlayers: §f" . count($this->plugin->getServer()->getOnlinePlayers()));
                $this->setLine("§3 ✪ §ePing: §" . $this->getPingColor($p->getNetworkSession()->getPing()) . $this->getPing($p) . "ms");
                $this->setLine("§3 ✪ §9Level: §f" . $user->getLevel());
                $this->setLine("§3 ✪ §aElo: §f" . $user->getElo());
                $this->setLine("§d † Your Stats †");
                $this->setLine("§3 》 §bPlayed: §f" . $user->getTimePlayed());
                $this->setLine("§3 》 §9Kills: §f" . $user->getKills());
                $this->setLine("§3 》 §cDeaths: §f" . $user->getDeaths());
                $this->setLine("§3 》 §eStreak: §f" . $user->getStreak());
                $this->setLine("§b ➺ §6Do /hud to hide");
            }
            $this->i = 14;
        } else {
            if ($this->scoreboard->hasScoreboard()) {
                $this->scoreboard->remove();
            }
        }
    }

    /**
     * @param Player $p
     * @return string
     */
    public function getPing(Player $p): string
    {
        return $p->getNetworkSession()->getPing() ?? "N/A";
    }

    /**
     * @param int|null $ping
     * @return string
     */
    public function getPingColor(?int $ping): string
    {
        if ($ping === null) return "f";
        $map = ["b", "a", "e", "6", "c", "4", "8"];
        return $map[(int) (($ping / 100) - 1)] ?? $map[count($map) - 1];
    }

    /**
     * @return User
     */
    public function getPlayer(): User
    {
        return $this->player;
    }

    /**
     * @param string $line
     */
    public function setLine(string $line): void
    {
        $this->scoreboard->setLine($this->i--, $line);
    }

}
