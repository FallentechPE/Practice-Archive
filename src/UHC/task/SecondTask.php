<?php


namespace UHC\task;


use pocketmine\scheduler\Task;
use UHC\Main;

class SecondTask extends Task
{

    /** @var Main */
    private Main $plugin;
    /** @var int */
    private const UPDATE_SLAPPER_SECS = 5;
    /** @var int */
    private int $i = self::UPDATE_SLAPPER_SECS;

    /**
     * SecondTask constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
    }

    public function onRun(): void
    {
        foreach (array_merge($this->plugin->potpvp,$this->plugin->cepvp) as $pname => $player) {
            if ($this->plugin->isInCombat($player, 2) === false) continue;
            if (($cps = $this->plugin->cps->getCPS($player, 1.0, 0)) > Main::MAX_CPS) {
                $this->plugin->sendDiscordMessage("Anti-Cheat", "`$pname` might be auto clicking, they're exceeding **" . Main::MAX_CPS . "** CPS cap!\nCPS Detected: **$cps**", "", Main::ANTI_CHEAT_WEBHOOK, "83E1E7");
                $this->plugin->sendStaffMessage(MAIN::AC_PREFIX . "§a`$pname` §cmight be auto clicking, they just recorded §e$cps CPS");
                continue;
            }
            if($player->isOnline()) {
                $player->sendTip("§1§lCPS: §r§f" . $cps);
            }
        }
        if (--$this->i < 0) {
            $this->plugin->displayType();
            $this->i = self::UPDATE_SLAPPER_SECS;
        }

    }

}