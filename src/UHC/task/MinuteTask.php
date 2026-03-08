<?php


namespace UHC\task;


use pocketmine\scheduler\Task;
use UHC\Main;

class MinuteTask extends Task
{

    /** @var Main */
    private Main $plugin;
    /** @var int */
    const CLEARLAGG = 4;
    /** @var int */
    private int $i = self::CLEARLAGG;

    /**
     * MinuteTask constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
    }

    public function onRun(): void
    {
        if (isset($this->plugin->cooldowns['weekly'])) {
            --$this->plugin->cooldowns['weekly']; // weekly leaderboards
            if ($this->plugin->cooldowns['weekly'] <= 0) {
                $this->plugin->getTop3Weekly();
                $this->plugin->resetweekly = true;
                unset($this->plugin->cooldowns['weekly']);
            }
        }
        if (isset($this->plugin->cooldowns['monthly'])) {
            --$this->plugin->cooldowns['monthly']; // monthly leaderboards
            if ($this->plugin->cooldowns['monthly'] <= 0) {
                $this->plugin->getTop3Monthly();
                $this->plugin->resetmonthly = true;
                unset($this->plugin->cooldowns['monthly']);
            }
        }
        --$this->i;
        if ($this->i <= 0) {
            $this->plugin->getServer()->getLogger()->info("Removed " . ($d = $this->plugin->getEvFunctions()->removeMobs()) . " mob" . ($d == 1 ? "" : "s") . " and " . ($d = $this->plugin->getEvFunctions()->removeEntities()) . " entit" . ($d == 1 ? "y" : "ies") . ".");
            $this->i = self::CLEARLAGG;
        }
    }

}