<?php

namespace UHC\user;

use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\player\Player;
use pocketmine\Server;
use UHC\duel\DuelArena;
use UHC\Main;
use UHC\ScoreboardAPI;
use UHC\task\ScoreboardTask;
use UHC\Title;
use UHC\util\data_object\PrefData;
use UHC\util\Queries;

class User
{

    /** @var string */
    private string $name;
    /** @var DuelArena|null */
    private ?DuelArena $arena = null;
    /** @var bool */
    private bool $online;
    /** @var array */
    private array $tags = [], $titles = [];
    /** @var string|null */
    private ?string $lastattacker = null;
    /** @var int */
    private int $kills = 0, $deaths = 0, $streak = 0, $crate = 0, $level = 1, $points = 0, $elo = 0, $seconds = 0, $waittime = 0, $weekly = 0, $monthly = 0, $seltag = -1, $seltitle = -1, $duelwon = 0, $duelplayed = 0;
    /** @var ScoreboardAPI */
    private ScoreboardAPI $scoreboard;
    /** @var ScoreboardTask */
    public ScoreboardTask $task;
    /** @var PrefData|null */
    private ?PrefData $pref_data = null;

    /**
     * User constructor.
     * @param string $name
     */
    public function __construct(string $name)
    {
        $this->name = $name;
        $this->online = false;
    }

    /**
     * @return bool
     */
    public function isOnline(): bool
    {
        return $this->online && $this->getPlayer() !== null;
    }

    /**
     * @return PrefData
     */
    public function getPref(): PrefData
    {
        return $this->pref_data ?? new PrefData();
    }

    public function setOnline(): void
    {
        $this->online = true;
        $this->setScoreboard();
    }

    public function setOffline(): void
    {
        $this->online = false;
        $this->lastattacker = null;
        $this->task->getHandler()->cancel();
        $this->updateAll();
    }

    /**
     * @param array $data
     */
    public function setStats(array $data): void
    {
        $this->seltag = $data['seltag'] ?? -1;
        $this->seltitle = $data['seltitle'] ?? -1;
        $this->tags = explode(",", $data['tags']) ?? [];
        $this->titles = Title::explodeTitle($data['titles']) ?? [];
        $this->kills = $data['kills'] ?? 0;
        $this->deaths = $data['deaths'] ?? 0;
        $this->crate = $data['crate'] ?? 0;
        $this->streak = $data['kstreak'] ?? 0;
        $this->level = $data['level'] ?? 1;
        $this->points = $data['points'] ?? 0;
        $this->elo = $data['elo'] ?? 0;
        $this->seconds = $data['seconds'] ?? 0;
        $this->pref_data = new PrefData($data['pref'] ?? "");
    }

    /**
     * @param array $data
     */
    public function setDuelStats(array $data): void
    {
        $this->duelplayed = $data['played'] ?? 0;
        $this->duelwon = $data['won'] ?? 0;
    }

    /**
     * @param array $data
     */
    public function setLeaderboardStats(array $data): void
    {
        $this->weekly = $data['weekly'] ?? 0;
        $this->monthly = $data['monthly'] ?? 0;
    }

    /**
     * @param int $seltitle
     */
    public function setSelectedTitle(int $seltitle): void
    {
        $this->seltitle = $seltitle;
    }

    /**
     * @param array $titles
     */
    public function setTitles(array $titles): void
    {
        $this->titles = $titles;
    }

    public function setScoreboard(): void
    {
        $this->scoreboard = new ScoreboardAPI($this->getPlayer());
        $this->task = new ScoreboardTask(Main::getInstance(), $this);
    }

    /**
     * @return int
     */
    public function getWaitTime(): int
    {
        return $this->waittime;
    }

    /**
     * @return int
     */
    public function getElo(): int
    {
        return $this->elo;
    }

    /**
     * @param int $weekly
     */
    public function addWeekly(int $weekly = 1): void
    {
        $this->weekly += $weekly;
    }

    public function setArena($arena): void
    {
        $this->arena = $arena;
    }

    public function getArena(): ?DuelArena
    {
        return $this->arena;
    }


    /**
     * @param string|null $lastattacker
     */
    public function setLastAttacker(?string $lastattacker): void
    {
        $this->lastattacker = $lastattacker;
    }

    /**
     * @return Player|null
     */
    public function getLastAttacker(): ?Player
    {
        if ($this->lastattacker === null) return null;
        else return Server::getInstance()->getPlayerExact($this->lastattacker);
    }

    /**
     * @return int
     */
    public function getWeekly(): int
    {
        return $this->weekly;
    }

    /**
     * @return int
     */
    public function getMonthly(): int
    {
        return $this->monthly;
    }

    /**
     * @param int $monthly
     */
    public function addMonthly(int $monthly = 1): void
    {
        $this->monthly += $monthly;
    }

    /**
     * @param int $sec
     */
    public function addWaitTime(int $sec = 1): void
    {
        $this->waittime += $sec;
    }

    /**
     * @param int $sec
     */
    public function setWaitTime(int $sec = 0): void
    {
        $this->waittime = $sec;
    }

    /**
     * @return ScoreboardAPI
     */
    public function getScoreboard(): ScoreboardAPI
    {
        return $this->scoreboard;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return int
     */
    public function getDuelWon(): int
    {
        return $this->duelwon;
    }

    /**
     * @return int
     */
    public function getDuelPlayed(): int
    {
        return $this->duelplayed;
    }

    /**
     * @return int
     */
    public function getKills(): int
    {
        return $this->kills;
    }

    /**
     * @return int
     */
    public function getDeaths(): int
    {
        return $this->deaths;
    }

    /**
     * @return int
     */
    public function getStreak(): int
    {
        return $this->streak;
    }

    /**
     * @return string
     */
    public function getTimePlayed(): string
    {
        return Main::getInstance()->getTimePlayed($this->seconds);
    }

    /**
     * @param int $played
     */
    public function addDuelPlayed(int $played = 1): void
    {
        $this->duelplayed += $played;
        $this->updateDuel();
    }

    /**
     * @param int $win
     */
    public function addDuelWin(int $win = 1): void
    {
        $this->duelwon += $win;
        Main::getInstance()->getTitle()->add($this->name, 3);
        Main::getInstance()->getTitle()->add($this->name, 4);
        $this->updateDuel();
    }

    /**
     * @return string
     */
    public function getSelectedTitle(): string
    {
        if ($this->seltitle !== -1) return "§7[" . Main::getInstance()->getTitle()->titles[$this->seltitle]["title"] . "§7] ";
        return "";
    }

    /**
     * @param int $elo
     */
    public function addElo(int $elo): void
    {
        $this->changeElo($this->elo + $elo);
    }

    /**
     * @param int $elo
     */
    public function removeElo(int $elo): void
    {
        $this->changeElo($this->elo - $elo);
    }

    /**
     * @param int $elo
     */
    public function changeElo(int $elo): void
    {
        $this->elo = max($elo, 0);
    }

    /**
     * @param int $kill
     */
    public function addKill(int $kill = 1): void
    {
        ++$this->streak;
        $this->addElo($elo = 5);
        $streak = $this->streak;
        $points = 15;
        $this->kills += $kill;
        Main::getInstance()->getTitle()->add($this->name, 7);
        Main::getInstance()->getTitle()->add($this->name, 8);
        Main::getInstance()->getTitle()->add($this->name, 9);
        Main::getInstance()->getTitle()->add($this->name, 10);
        $this->getPlayer()->sendMessage("§a§l> §r§aAdded §e+$elo elo §aand §b+$points Points §aand for Killing!\n§bStreak = §a§l$streak");
        if ($streak != 0 && $streak % 10 == 0) {
            Server::getInstance()->broadcastMessage(Main::PREFIX . "§a{$this->getPlayer()->getDisplayName()} §eis on a killstreak of §d{$streak}§e!");
            $streakp = ($streak / 10) * 5;
            $points += $streakp;
            $this->getPlayer()->sendMessage("§b§l> §r§eYou get extra §b+$streakp Points §eand from your streak!");
        }
        $this->addPoints($points);
    }

    /**
     * @param int $death
     */
    public function addDeath(int $death = 1): void
    {
        $this->removeElo(3);
        $this->deaths += $death;
        Main::getInstance()->getTitle()->add($this->name, 5);
        Main::getInstance()->getTitle()->add($this->name, 6);
        $streak = $this->streak;
        $this->streak = 0;
        if ($streak !== 0) $this->getPlayer()->sendMessage("§c§l> §r§cLost §e-3 elo §cand Kill streak of §b$streak §cfor Dying!");
        else    $this->getPlayer()->sendMessage("§c§l> §r§cLost §e-3 elo §cfor Dying!");
        $this->checkKillCombos();
    }

    public function checkKillCombos(): void
    {
        $cause = $this->getPlayer()->getLastDamageCause();
        if ($cause instanceof EntityDamageByEntityEvent) {
            $killer = $cause->getDamager();
            if ($killer instanceof Player) {
                if (isset(Main::getInstance()->killcombos[$killer->getName()])) {
                    $kill = Main::getInstance()->killcombos[$killer->getName()];
                    if ((time() - $kill["time"]) <= 15) {
                        ++Main::getInstance()->killcombos[$killer->getName()]["count"];
                        $count = $kill["count"] + 1;
                        if ($count == 3) Main::getInstance()->getTitle()->add($killer->getName(), 1);
                        if ($count == 5) Main::getInstance()->getTitle()->add($killer->getName(), 2);
                        return;
                    }
                }
                Main::getInstance()->killcombos[$killer->getName()] = ["time" => time(), "count" => 1];
            }
        }
    }

    /**
     * @param int $seconds
     */
    public function addSeconds(int $seconds = 1): void
    {
        $this->changeSeconds($this->seconds + $seconds);
    }

    /**
     * @param int $seconds
     */
    public function changeSeconds(int $seconds): void
    {
        $this->seconds = $seconds;
        if (($this->seconds % 30) === 0) $this->updateStats();
    }

    /**
     * @param int $points
     */
    public function addPoints(int $points): void
    {
        $this->addWeekly($points);
        $this->addMonthly($points);
        $level = $this->level;
        $exp = $this->points;
        if (($total = $exp + $points) > ($needed = $level * 200)) {
            $left = $total - $needed;
            $new = $level + 1;
            $this->getPlayer()->sendTitle("§e§lLevel Up!", "§r§e$level §a-> §e$new");
            $this->changePoint($left, $new);
        } else {
            if ($exp + $points >= 0) {
                $this->changePoint($exp + $points, $this->level);
            } else {
                if ($this->level == 1) {
                    $this->changePoint(0, 1);
                } else {
                    $this->changePoint(($this->level * 200) + $points, $this->level - 1);
                }
            }
        }
    }

    /**
     * @param int $point
     * @param int $level
     */
    public function changePoint(int $point, int $level): void
    {
        if ($this->level !== $level) {
            Main::getInstance()->getEvFunctions()->setRank($this->getPlayer(), $level);
        }
        $this->updateLeaderboards();
        $this->points = $point;
        $this->level = $level;
    }

    /**
     * @return int
     */
    public function getLevel(): int
    {
        return $this->level;
    }

    /**
     * @return int
     */
    public function getPoints(): int
    {
        return $this->points;
    }

    /**
     * @return int
     */
    public function getPointsNeeded(): int
    {
        return $this->level * 200;
    }

    /**
     * @return Player|null
     */
    public function getPlayer(): ?Player
    {
        return Server::getInstance()->getPlayerExact($this->name);
    }

    /**
     * @return array
     */
    public function getTitles(): array
    {
        return $this->titles;
    }

    /**
     * @return string
     */
    public function getTagsString(): string
    {
        return implode(",", $this->tags);
    }

    /**
     * @return array
     */
    public function getCompleteData(): array
    {
        if($this->pref_data == null){
            $this->pref_data = new PrefData();
        }
        return [
            "name" => $this->name,
            "seltag" => $this->seltag,
            "seltitle" => $this->seltitle,
            "tags" => $this->getTagsString(),
            "titles" => Title::implodeTitle($this->titles),
            "kills" => $this->kills,
            "deaths" => $this->deaths,
            "kstreak" => $this->streak,
            "crate" => $this->crate,
            "level" => $this->level,
            "points" => $this->points,
            "elo" => $this->elo,
            "seconds" => $this->seconds,
            "weekly" => $this->weekly,
            "monthly" => $this->monthly,
            "duelwon" => $this->duelwon,
            "duelplayed" => $this->duelplayed,
            "pref" => json_encode($this->pref_data),
        ];
    }

    public function updateAll(): void
    {
        $data = $this->getCompleteData();
        Main::getInstance()->getConnector()->executeChange(Queries::STATS_UPDATE, $data);
        Main::getInstance()->getConnector()->executeChange(Queries::DUEL_UPDATE, $data);
        Main::getInstance()->getConnector()->executeChange(Queries::LEADERBOARDS_UPDATE, $data);
    }

    public function updateStats(): void
    {
        $data = $this->getCompleteData();
        Main::getInstance()->getConnector()->executeChange(Queries::STATS_UPDATE, $data);
    }

    public function updateDuel(): void
    {
        $data = $this->getCompleteData();
        Main::getInstance()->getConnector()->executeChange(Queries::DUEL_UPDATE, $data);
    }

    public function updateLeaderboards(): void
    {
        $data = $this->getCompleteData();
        Main::getInstance()->getConnector()->executeChange(Queries::LEADERBOARDS_UPDATE, $data);
    }

    /**
     * @param string $str
     */
    public function setSwordCEPref(string $str): void{
        $this->pref_data->sword_ces = $str;
    }

    /**
     * @param string $str
     */
    public function setArmorCEPref(string $str): void{
        $this->pref_data->sword_ces = $str;
    }

}