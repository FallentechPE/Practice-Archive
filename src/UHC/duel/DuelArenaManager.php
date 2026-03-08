<?php


namespace UHC\duel;


use JsonException;
use pocketmine\player\Player;
use pocketmine\utils\Config;
use pocketmine\utils\TextFormat;
use pocketmine\world\World;
use UHC\Main;
use UHC\Manager;

class DuelArenaManager
{

    /** @var int */
    public const MAX_PLAYERS = 2;
    /** @var Main */
    public Main $pl;
    /** @var Manager */
    public Manager $man;
    /** @var DuelArena[] */
    public array $arenas = [];
    /** @var array */
    public array $queue = [];
    /** @var Config|null */
    public ?Config $arenaMap = null;
    public array $setUp = [];
    /** @var World|null */
    public ?World $waitingLobby = null;

    /**
     * DuelArenaManager constructor.
     * @param Main $plugin
     * @param Manager $manager
     */
    public function __construct(Main $plugin, Manager $manager)
    {
        $this->pl = $plugin;
        $this->man = $manager;
    }

    public function init(): void
    {
        if (!$this->pl->getServer()->getWorldManager()->loadWorld(Main::DUEL_WAITING_LOBBY, true)) {
            $this->pl->getLogger()->error(TextFormat::AQUA . Main::DUEL_WAITING_LOBBY . TextFormat::RED . " not found, no arenas registered.");
            return;
        }
        $this->waitingLobby = $this->pl->getServer()->getWorldManager()->getWorldByName(Main::DUEL_WAITING_LOBBY);
        if (!$this->pl->getServer()->getWorldManager()->loadWorld(Main::DUEL_WORLD, true)) {
            $this->pl->getLogger()->error(TextFormat::AQUA . Main::DUEL_WORLD . TextFormat::RED . " not found");
            return;
        }
        @mkdir($this->pl->getDataFolder() . "DuelArenas");
        $arenaCounter = 0;
        foreach (glob($this->pl->getDataFolder() . "DuelArenas/*.yml") as $file) {
            $arenaconfig = new Config($file, Config::YAML);
            if ($arenaconfig->get("enabled")) {
                $newArena = new DuelArena($this->pl, $arenaconfig);
                $this->arenas[] = $newArena;
                $arenaCounter++;
            }
        }
        $this->pl->getLogger()->info(TextFormat::GREEN . "Total Duel Arena(s): " . TextFormat::AQUA . $arenaCounter);
    }

    /**
     * @param Player $player
     * @param string $arenaName
     * @param string $builder
     * @return void
     */
    public function setDuelArena(Player $player, string $arenaName, string $builder): void
    {
        $this->arenaMap = new Config($this->pl->getDataFolder() . "DuelArenas/" . $arenaName . ".yml", Config::YAML);
        $this->arenaMap->set("enabled");
        $this->arenaMap->set("name", $arenaName);
        $this->arenaMap->set("builder", $builder);
        try {
            $this->arenaMap->save();
        } catch (JsonException) {
        }
        $player->sendMessage(TextFormat::GREEN . "Please break Player 1 position");
        $this->setUp[$player->getName()] = "p1";
    }

    /**
     * @param Player $player
     * @param Player $dueler
     * @param string $type
     */
    public function joinQueueInvite(Player $player, Player $dueler, string $type): void
    {
        if (empty($this->arenas)) {
            $this->sendMessage($player, "§cNo Duel Arenas detected!");
            $this->sendMessage($dueler, "§cNo Duel Arenas detected!");
            return;
        }
        $count = $this->getTypeQueueCount($type);
        if ($count % 2 == 0) {
            $this->queue[$player->getName()] = $type;
            $this->queue[$dueler->getName()] = $type;
        } else {
            end($this->queue);
            $lastkey = key($this->queue);
            reset($this->queue);
            $lasttype = array_pop($this->queue);
            $this->queue[$player->getName()] = $type;
            $this->queue[$dueler->getName()] = $type;
            $this->queue[$lastkey] = $lasttype;
        }
        $player->teleport($this->waitingLobby->getSpawnLocation());
        $dueler->teleport($this->waitingLobby->getSpawnLocation());
        $this->man->resetPlayer($player);
        $this->man->resetPlayer($dueler);
        $player->getInventory()->setItem(8, $this->pl->giveItem("leave", mt_rand(1, 10)));
        $dueler->getInventory()->setItem(8, $this->pl->giveItem("leave", mt_rand(1, 10)));
        foreach ($this->queue as $name => $sel) {
            $p = $this->pl->getServer()->getPlayerExact($name);
            $this->sendMessage($p, "§a{$player->getDisplayName()} §ehas joined the §c§lDuel §r§equeue.");
            $this->sendMessage($p, "§a{$dueler->getDisplayName()} §ehas joined the §c§lDuel §r§equeue.");
        }
        $this->checkQueue();
    }

    /**
     * @param Player $player
     * @param String $message
     */
    public function sendMessage(Player $player, string $message = ""): void
    {
        $player->sendMessage(Main::DUEL_PREFIX . $message);
    }

    /**
     * @param string $type
     * @return int
     */
    public function getTypeQueueCount(string $type): int
    {
        $vals = array_count_values($this->queue);
        return ($vals[$type] ?? 0);
    }

    public function checkQueue(): void
    {
        $count = $this->getMaxCount();
        if ($count >= 2) {
            $freeArena = null;
            $freeArenaCount = 0;
            foreach ($this->arenas as $arena) {
                if (!$arena->active) {
                    $freeArenaCount++;
                    $freeArena[$freeArenaCount] = $arena;
                }
            }
            if ($freeArena == null) {
                foreach ($this->queue as $name => $type) {
                    $player = $this->pl->getServer()->getPlayerExact($name);
                    $this->sendMessage($player, "§cNo free arena. §ePlease wait for some time.");
                }
                return;
            }
            $freeArenas = count($freeArena);
            $finalArena = mt_rand(1, $freeArenas);
            $room = $freeArena[$finalArena];
            $maxtype = $this->getRecentMaxType();
            if ($maxtype != "") {
                $roundPlayers = array();
                $p1 = $this->getDuelTypePlayer($maxtype);
                $p2 = $this->getDuelTypePlayer($maxtype);
                if ($p1 != null and $p2 != null) {
                    array_push($roundPlayers, $p1, $p2);
                    $room->startRound($roundPlayers, $maxtype);
                    new DuelArenaEvents(Main::getInstance(),$room);
                }
            }
        }
    }

    /**
     * @return int
     */
    public function getMaxCount(): int
    {
        $vals = array_count_values($this->queue);
        if (empty($vals)) return 0;
        else return max($vals);
    }

    /**
     * @return string
     */
    public function getRecentMaxType(): string
    {
        $vals = array_count_values($this->queue);
        if (!empty($vals)) {
            foreach ($vals as $type => $times) {
                if ($times >= 2) return $type;
            }
        }
        return "";
    }

    /**
     * @param String $type
     * @return Player|null
     */
    public function getDuelTypePlayer(string $type): ?Player
    {
        foreach ($this->queue as $name => $sel) {
            if ($sel == $type) {
                unset($this->queue[$name]);
                return $this->pl->getServer()->getPlayerExact($name);
            }
        }
        return null;
    }

    /**
     * @return int
     */
    public function getQueueCount(): int
    {
        return count($this->queue);
    }

    /**
     * @param Player $player
     * @param string $type
     */
    public function joinQueue(Player $player, string $type): void
    {
        if (empty($this->arenas)) {
            $this->sendMessage($player, "§cNo Duel Arenas detected!");
            return;
        }
        if (isset($this->queue[$player->getName()])) {
            $this->sendMessage($player, "§cYou are already in a queue.");
            return;
        }
        if ($this->man->getPlayerArena($player) != null) {
            $this->sendMessage($player, "§cYou are already in a game.");
            return;
        }
        $this->queue[$player->getName()] = $type;
        $this->sendMessage($player, "§eSending you to a §a" . ucfirst($type) . " §c§lDuel §r§equeue...");
        $player->teleport($this->waitingLobby->getSpawnLocation(), 0.0, 0.0);
        $this->man->resetPlayer($player);
        $player->getInventory()->setItem(8, $this->pl->giveItem("leave", mt_rand(1, 10)));
        foreach ($this->queue as $name => $sel) {
            $p = $this->pl->getServer()->getPlayerExact($name);
            $this->sendMessage($p, "§a{$player->getDisplayName()} §ehas joined the §a" . ucfirst($type) . " §c§lDuel §r§equeue.");
        }
        $this->checkQueue();
    }

    /**
     * @return int
     */
    public function getPlayingCount(): int
    {
        $count = 0;
        foreach ($this->arenas as $arena) {
            if ($arena->active) {
                $count += 2;
            }
        }
        return $count;
    }

    /**
     * @return int
     */
    public function getRequiredPlayers(): int
    {
        return 1;
    }

    /**
     * @param Player $player
     * @return bool
     */
    public function isInQueue(Player $player): bool
    {
        return isset($this->queue[$player->getName()]);
    }

    /**
     * @param Player $player
     */
    public function leaveQueue(Player $player): void
    {
        unset($this->queue[$player->getName()]);
        $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
        $user->setWaitTime();
        foreach ($this->queue as $name => $sel) {
            $player = $this->pl->getServer()->getPlayerExact($name);
            $this->sendMessage($player, "§a{$player->getDisplayName()} §chas left the queue.");
        }
        $this->checkQueue();
    }

}