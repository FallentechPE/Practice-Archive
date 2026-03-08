<?php


namespace UHC\task;


use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\world\sound\BlazeShootSound;
use pocketmine\world\sound\NoteInstrument;
use pocketmine\world\sound\NoteSound;
use UHC\duel\DuelArena;
use UHC\Main;
use UHC\user\UserManager;

class DuelArenaSchedule extends Task
{

    /** @var int */
    public const RESET_TIME = 3;
    /** @var int */
    public const FULL_PRE_TIME = 5;
    /** @var Main */
    public Main $pl;
    /** @var DuelArena */
    public DuelArena $arena;
    /** @var ?UserManager */
    public UserManager|null $um = null;
    /** @var int */
    public int $startTime = self::FULL_PRE_TIME;
    /** @var int */
    private int $resetTimer = self::RESET_TIME;

    /**
     * DuelArenaSchedule constructor.
     * @param Main $plugin
     * @param DuelArena $arena
     */
    public function __construct(Main $plugin, DuelArena $arena)
    {
        $this->pl = $plugin;
        $this->arena = $arena;
        $this->um = $plugin->getUserManager();
    }

    public function onRun(): void
    {
        $count = count($this->arena->players);
        if (!$this->arena->inGameStatus) {
            $this->startTime--;
            if ($this->startTime > 0 && $this->startTime <= self::FULL_PRE_TIME) {
                foreach ($this->arena->players as $player) {
                    $player->sendTitle("§a" . $this->startTime, "§eGet Ready for §d§lDuel!", 20, 20, 20);
                    $this->sendSound($player);
                }
            } else {
                if ($count == 2) {
                    $this->arena->startGame();
                    foreach ($this->arena->players as $player) {
                        $player->getWorld()->addSound($player->getPosition(), new BlazeShootSound());
                        //$this->sendSound($player, 24);
                    }
                } else {
                    $this->arena->stopGame();
                }
            }
        } else {
            if ($count == 2) {
                $this->arena->gameTime--;
                if ($this->arena->gameTime == 0) $this->arena->noWinners();
                if ($this->arena->gameTime >= 1) {
                    foreach ($this->arena->players as $pname => $player) {
                        if (($cps = $this->pl->cps->getCPS($player, 1.0, 0)) > Main::MAX_CPS) {
                            $this->pl->sendDiscordMessage("Anti-Cheat", "`$pname` might be auto clicking, they're exceeding **" . Main::MAX_CPS . "** CPS cap!\nCPS Detected: **$cps**", "", Main::ANTI_CHEAT_WEBHOOK, "83E1E7");
                            $this->pl->sendStaffMessage(MAIN::AC_PREFIX . "§a`$pname` §cmight be auto clicking, they just recorded §e$cps CPS");
                            continue;
                        }
                        if($player->isOnline()) {
                            try {
                                $player->sendTip("§eDuel Type: §f" . ucfirst($this->arena->type) . "\n§bTime Left: §e" . $this->getTimeLeft() . "\n§1§lCPS: §r§f" . $cps);
                            } finally {
                                //broke
                            }
                        }
                    }
                    foreach ($this->arena->spectators as $player) {
                        $user = $this->um->getOnlineUser($player->getName());
                        $user->getScoreboard()->remove();
                        $player->sendTip("§eYou're spectating!\n§b§a[§c" . $this->arena->type . "§a]\n§a[" . $this->getTimeLeft() . "§a]");
                    }
                }
            }
        }
        if ($this->arena->resetArena) {
            $this->resetTimer--;
            if ($this->resetTimer <= 0) {
                foreach ($this->arena->inGamePlayers as $name => $player) {
                    unset($this->arena->inGamePlayers[$name]);
                }
                $this->arena->resetArena();
                $this->arena->resetArena = false;
                $this->resetTimer = self::RESET_TIME;
            }
        }
    }

    /**
     * @param Player $player
     */
    public function sendSound(Player $player): void
    {
        $player->getWorld()->addSound($player->getPosition(), new NoteSound(NoteInstrument::DOUBLE_BASS(), 50), $player->getWorld()->getPlayers());
    }

    /**
     * @return string
     */
    public function getTimeLeft(): string
    {
        return $this->getTimeString($this->arena->gameTime);
    }

    /**
     * @param int $secs
     * @return string
     */
    public function getTimeString(int $secs): string
    {
        $seconds = floor($secs % 60);
        $minutes = 0;
        if ($secs >= 60) $minutes = floor($secs / 60);
        return ($minutes !== 0 ? $minutes . "min " : "") . $seconds . "s";
    }

    /**
     * @param Player $player
     * @param string $message
     */
    public function sendMessage(Player $player, string $message = ""): void
    {
        $player->sendMessage(Main::DUEL_PREFIX . $message);
    }

}