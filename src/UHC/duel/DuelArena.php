<?php


namespace UHC\duel;


use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\VanillaItems;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\scheduler\TaskHandler;
use pocketmine\utils\Config;
use pocketmine\world\Position;
use pocketmine\world\World;
use UHC\Main;
use UHC\Manager;
use UHC\task\DuelArenaSchedule;

class DuelArena
{

    /** @var int */
    public const MATCH_TIME = 5; // MIN OF DUEL TIME
    /** @var Main */
    public Main $pl;
    /** @var Config */
    public Config $config;
    /** @var string */
    public string $worldName = "", $arenaName = "", $won = "", $lost = "", $wondisp = "", $lostdisp = "", $type = "", $builder = "";
    /** @var ?World */
    public World|null $world = null;
    /** @var bool */
    public bool $active = false, $inGameStatus = false, $pvpStatus = false, $over = false, $resetArena = false;
    /** @var int */
    public int $gameTime = self::MATCH_TIME * 60, $hpleft = 0;
    /** @var Player[] */
    public array $players = [], $spectators = [], $allPlayers = [], $inGamePlayers = [], $types = [];
    /** @var ?TaskHandler $task */
    public TaskHandler|null $task = null;
    /** @var ?Manager */
    public Manager|null $man = null;
    /** @var ?DuelArenaManager */
    public DuelArenaManager|null $dm = null;

    /**
     * DuelArena constructor.
     * @param Main $plugin
     * @param Config $config
     */
    public function __construct(Main $plugin, Config $config)
    {
        $this->pl = $plugin;
        $this->config = $config;
        $this->worldName = Main::DUEL_WORLD;
        $this->world = $plugin->getServer()->getWorldManager()->getWorldByName($this->worldName);
        $this->arenaName = $config->get("name");
        $this->builder = $config->get("builder");
        $this->man = $plugin->getManager();
        $this->dm = $this->man->getDuelArenaManager();
        $this->setTypes();
    }

    public function setTypes(): void
    {
        $this->types = [
            "classic" => [],
            "combo" => [],
            "nodebuff" => [],
            "gapple" => [],
        ];
    }

    /**
     * @param array $players
     * @param string $type
     */
    public function startRound(array $players, string $type): void
    {
        $this->active = true;
        $this->task = $this->pl->getScheduler()->scheduleRepeatingTask(new DuelArenaSchedule($this->pl, $this), 20);
        $play = $players;
        $players = [];
        foreach ($play as $player) $players[$player->getName()] = $player;
        $this->type = $type;
        $this->players = $players;
        $this->allPlayers = $players;
        $this->inGamePlayers = $players;
        $i = 1;
        foreach ($this->players as $name => $p) {
            if ($p->isConnected()) {
                $this->man->resetPlayer($p);
                $this->sendMessage($p, "§a" . $this->getName() . " §eMap made by - §b" . ucfirst($this->builder) . "!");
                $user = $this->pl->getUserManager()->getOnlineUser($name);
                $user->setArena($this);
                $p->setImmobile();
                $p->setGamemode(GameMode::ADVENTURE());
                $pos = $this->config->get("Player" . $i++);
                $x = $pos['x'];
                $z = $pos['z'];
                $p->teleport(new Position($x + .5, $pos['y'] + 1, $z + .5, $this->world), 0.0, 0.0);
                $p->sendTitle("§aGet Ready", "Duel will start now", 20, 40, 20);
            } else {
                $this->stopGame();
            }
        }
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
     * @return string
     */
    public function getName(): string
    {
        return ucfirst($this->arenaName);
    }

    public function stopGame(): void
    {
        $this->resetArena = true;
    }

    public function startGame(): void
    {
        $this->inGameStatus = true;
        $this->pvpStatus = true;
        foreach ($this->players as $name => $p) { // TODO: ACC TO RANK
            $user = $this->pl->getUserManager()->getOnlineUser($name);
            $user->addDuelPlayed();
            $this->setKit($p);
            $p->sendTitle("§eDuelType: §l§b" . ucfirst($this->type), "DUEL!", 20, 20, 20);
            $p->setImmobile(false);
            $p->setGamemode(GameMode::ADVENTURE());
        }
    }

    /**
     * @param Player $player
     */
    public function setKit(Player $player): void
    {
        $inv = $player->getInventory();
        $inv->setHeldItemIndex(0);
        $arm = $player->getArmorInventory();
        $unbreaking = new EnchantmentInstance(VanillaEnchantments::UNBREAKING(), 10);
        switch ($this->type) {
            case "nodebuff":
                $item = VanillaItems::DIAMOND_SWORD();
                $item->setCustomName("§r§b§lNo Debuff");
                $inv->setItem(0, $item);
                $item = VanillaItems::ENDER_PEARL()->setCount(16);
                $inv->setItem(1, $item);

                $pitem = VanillaItems::STRONG_HEALING_SPLASH_POTION();
                $inv->setItem(2, $pitem);
                $inv->setItem(3, $pitem);
                $inv->setItem(4, $pitem);
                $inv->setItem(5, $pitem);
                $inv->setItem(6, $pitem);
                $inv->setItem(7, $pitem);

                $item = VanillaItems::STEAK()->setCount(64);
                $inv->setItem(8, $item);

                Manager::fillInventory($player, $pitem);

                $arm->setHelmet(VanillaItems::DIAMOND_HELMET()->addEnchantment($unbreaking));
                $arm->setChestplate(VanillaItems::DIAMOND_CHESTPLATE()->addEnchantment($unbreaking));
                $arm->setLeggings(VanillaItems::DIAMOND_LEGGINGS()->addEnchantment($unbreaking));
                $arm->setBoots(VanillaItems::DIAMOND_BOOTS()->addEnchantment($unbreaking));
                break;
            case "classic":
                $item = VanillaItems::IRON_SWORD();
                $item->addEnchantment($unbreaking);
                $item->addEnchantment(new EnchantmentInstance(VanillaEnchantments::SHARPNESS(), 2));
                $item->setCustomName("§r§b§lClassic");
                $inv->setItem(0, $item);
                $inv->setItem(1, VanillaItems::BREAD()->setCount(64));

                $arm->setHelmet(VanillaItems::DIAMOND_HELMET()->addEnchantment($unbreaking));
                $arm->setChestplate(VanillaItems::DIAMOND_CHESTPLATE()->addEnchantment($unbreaking));
                $arm->setLeggings(VanillaItems::DIAMOND_LEGGINGS()->addEnchantment($unbreaking));
                $arm->setBoots(VanillaItems::DIAMOND_BOOTS()->addEnchantment($unbreaking));
                break;
            case "gapple":
                $effect = new EffectInstance(VanillaEffects::SPEED(), 55555 * 20, 1, false);
                $player->getEffects()->add($effect);
                $item = VanillaItems::DIAMOND_SWORD();
                $item->addEnchantment($unbreaking);
                $item->setCustomName("§r§b§lGapple");
                $inv->setItem(0, $item);
                $item = VanillaItems::GOLDEN_APPLE()->setCount(32);
                $inv->setItem(1, $item);
                $item = VanillaItems::STEAK()->setCount(64);
                $inv->setItem(2, $item);
                $item = VanillaItems::BUCKET();
                $inv->setItem(7, $item);
                $item = VanillaItems::NIGHT_VISION_POTION();
                $inv->setItem(8, $item);

                $arm->setHelmet(VanillaItems::DIAMOND_HELMET()->addEnchantment($unbreaking));
                $arm->setChestplate(VanillaItems::DIAMOND_CHESTPLATE()->addEnchantment($unbreaking));
                $arm->setLeggings(VanillaItems::DIAMOND_LEGGINGS()->addEnchantment($unbreaking));
                $arm->setBoots(VanillaItems::DIAMOND_BOOTS()->addEnchantment($unbreaking));
                break;
            case "combo":
                $effect = new EffectInstance(VanillaEffects::REGENERATION(), 55555 * 20, 2, false);
                $player->getEffects()->add($effect);
                $effect = new EffectInstance(VanillaEffects::SPEED(), 55555 * 20, 1, false);
                $player->getEffects()->add($effect);
                $inv->setItem(0, VanillaItems::STEAK()->setCount(64));
                break;
        }
    }

    public function resetArena(): void
    {
        $this->active = false;
        $this->gameTime = self::MATCH_TIME * 60;
        $this->inGameStatus = false;
        $this->over = false;
        $this->players = [];
        $this->spectators = [];
        $this->allPlayers = [];
        $this->inGamePlayers = [];
        $this->type = "";
        $this->hpleft = 0;
        $this->won = "";
        $this->wondisp = "";
        $this->lost = "";
        $this->lostdisp = "";
        $this->pvpStatus = false;
        $this->resetArena = false;
        $this->setTypes();
        $this->world = $this->pl->getServer()->getWorldManager()->getWorldByName($this->worldName);
        $this->task->cancel();
        $this->task = null;
        $this->pl->displayType();
        $this->dm->checkQueue();
    }

    /**
     * @param Player $player
     */
    public function playerDeath(Player $player): void
    {
        $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
        $user->addDeath();
        $user->setArena(null);
        $player->sendTitle("§c§lYou Lost", "", 20, 20, 20);
        $this->checkRemaining($player);
    }

    /**
     * @param Player $player
     */
    public function playerQuit(Player $player): void
    {
        $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
        $user->addDeath();
        $user->setArena(null);
        $this->checkRemaining($player);
    }

    /**
     * @param Player $player
     */
    public function checkRemaining(Player $player): void
    {
        $this->lost = $player->getName();
        $this->lostdisp = $player->getDisplayName();
        unset($this->players[$player->getName()]);
        foreach ($this->players as $name => $player) { // last survivor
            $this->won = $name;
            $this->wondisp = $player->getDisplayName();
            $this->hpleft = (int)$player->getHealth();
            $this->rewardWinner($name);
            $player->setImmobile(false);
            $player->setGamemode(GameMode::ADVENTURE());
        }
        $this->over = true;
        foreach ($this->allPlayers as $key => $play) {
            unset($this->allPlayers[$key]);
            $this->pl->teleportToSpawn($play);
        }
        $this->spectators = [];
        $this->stopGame(); // resets all variables and arena and task
    }

    /**
     * @param string $name
     */
    public function rewardWinner(string $name): void
    {
        $potswin = 0;
        // REWARD WINNER
        if (($user = $this->pl->getUserManager()->getOnlineUser($name)) !== null) {
            $potswin = $this->pl->getPots($user->getPlayer());
            $user->setArena(null);
            $user->addDuelWin();
            $user->addKill();
            $user->addPoints(30);
            if ($this->type != "nodebuff") $user->getPlayer()->sendTitle("§l§k§a|| §r§eDuel Victory §k§l§a||§r", "§aYou won the duel!");
            else    $user->getPlayer()->sendTitle("§l§k§a|| §r§eDuel Victory §k§l§a||§r", "§aYou won the duel by §d$potswin");
        }
        unset($this->players[$name]);
        foreach ($this->pl->getServer()->getOnlinePlayers() as $player) {
            if (($user = $this->pl->getUserManager()->getOnlineUser($player->getName())) !== null) {
                if ($user->getArena() == null) {
                    if ($this->type != "nodebuff") $player->sendMessage(Main::PREFIX . "➼ §a{$this->wondisp}§7[§f§l{$this->hpleft}§cHP§r§7] §ehas won the §d§lDuel §r§eagainst §a$this->lostdisp §eat type §b" . ucfirst($this->type) . "! §eMap - §6{$this->getName()}");
                    else    $player->sendMessage(Main::PREFIX . "➼ §a{$this->wondisp}§7[§f§l{$this->hpleft}§cHP§r§7]§7[§d{$potswin}§7] §ehas won the §d§lDuel §r§eagainst §a$this->lostdisp §eat type §b" . ucfirst($this->type) . "! §eMap - §6{$this->getName()}");
                }
            }
        }
    }

    public function noWinners(): void
    {
        $this->over = true;
        foreach ($this->players as $player) {
            $player->setImmobile(false);
            $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
            if($user->isOnline()) {
                $user->setArena(null);
            }
        }
        foreach ($this->allPlayers as $key => $play) {
            $this->sendMessage($play, "No winners! Round ended.");
            unset($this->allPlayers[$key]);
            $this->pl->teleportToSpawn($play);
        }
        $this->stopGame();
    }

    /**
     * @param String $name
     * @return Player|null
     */
    public function getAgainst(string $name): ?Player
    {
        foreach ($this->players as $key => $player) {
            if ($key != $name) return $player;
        }
        return null;
    }

    /**
     * @param Player $player
     * @return bool
     */
    public function isPlayerInArena(Player $player): bool
    {
        return isset($this->allPlayers[$player->getName()]);
    }

}
