<?php


namespace UHC;

use DateTime;
use Exception;
use PermsX\PermsAPI;
use pocketmine\data\bedrock\PotionTypeIds;
use pocketmine\entity\Entity;
use pocketmine\entity\EntityDataHelper;
use pocketmine\entity\Human;
use pocketmine\entity\object\PrimedTNT;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\item\ItemIds;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\network\mcpe\protocol\AddActorPacket;
use pocketmine\network\mcpe\protocol\PlaySoundPacket;
use pocketmine\network\mcpe\protocol\types\entity\PropertySyncData;
use pocketmine\permission\DefaultPermissions;
use pocketmine\permission\Permissible;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\Config;
use pocketmine\utils\Random;
use pocketmine\utils\TextFormat;
use pocketmine\world\World;
use poggit\libasynql\DataConnector;
use poggit\libasynql\libasynql;
use slapper\entities\SlapperHuman;
use Staff\StaffAPI;
use UHC\command\CommandFactory;
use UHC\enchants\EnchantFactory;
use UHC\item\Crossbow;
use UHC\item\IFactory;
use UHC\particle\ParticleManager;
use UHC\task\async\SendDiscord;
use UHC\task\EffectTask;
use UHC\task\MinuteTask;
use UHC\task\SecondTask;
use UHC\UI\FormFunctions;
use UHC\user\UserManager;
use UHC\util\Queries;
use UHC\util\Utils;

class Main extends PluginBase
{

    /** @var array */
    public array $event = [], $windows = [], $gapple = [], $turnOffNight = [], $autosprint = [], $reply = [], $duelinv = [], $rekit = [], $combatlog = [], $epearls = [], $god = [], $deathmessages = [], $killcombos = [], $items = [], $using = [], $players = [], $cooldowns = [], $ranks = [];
    public static array $crossbowLoadData = [];
    public array $notnt;
    /** @var Player[] */
    public array $hidden = [], $potpvp = [], $cepvp = [];
    /** @var array */
    public array $config = [], $msgs = [];
    public static array $capes = [];
    /** @var Manager|null */
    public Manager|null $manager = null;
    /** @var DataConnector */
    private DataConnector $connector;
    public $cps = null;
    /** @var bool */
    public bool $restarting = false, $resetweekly = false, $resetmonthly = false, $loaded = false;
    /** @var ParticleManager */
    private ParticleManager $pm;
    /** @var Title|null */
    private ?Title $title = null;
    /** @var StaffAPI|null */
    public ?StaffAPI $staffapi = null;
    /** @var PermsAPI|null */
    public ?PermsAPI $permsapi = null;
    /** @var Backup */
    private Backup $backup;
    public $gandalf = null;
    /** @var Main */
    private static Main $instance;
    /** @var FormFunctions */
    private FormFunctions $formfunc;
    /** @var UserManager|null */
    private ?UserManager $userManager = null;
    /** @var EvFunctions|null */
    private ?EvFunctions $evFunctions = null;
    /** @var string */
    public string $server = "Practice";
    /** @var string */
    public string $sctitle = "§l§bFT §cPractice";
    public const MAX_PLAYERS = 80;
    public const PREFIX = "§l§a[§bFT§a]>§r ";
    public const DUEL_PREFIX = "§l§b[§eDuels§b]>§r ";
    public const AC_PREFIX = "§l§a[§cAnti§4Cheat§a]>§r ";
    public const DEFAULT_WORLD = "lobby";
    public const POTPVP_WORLD = "PotPvP";
    public const POTPVP_PVP_Y = 85;
    public const CEPVP_WORLD = "CePvP";
    protected array $enchantments = [];
    public const DUEL_WORLD = "PvP";
    public const DUEL_WAITING_LOBBY = "waiting3";
    public const EPEARL_COOLDOWN = 15;
    public const MAX_CPS = 25;
    /** @var array[] */
    protected const ENTITIES = [
    ];
    public const ANTI_CHEAT_WEBHOOK = "https://discord.com/api/webhooks/";
    /** @var array */
    public array $os;

    /** @var string[] */
    public const SLAPPER_RESERVED_NAMES = [
        "potpvp" => "potpvp arena",
        "duel" => "duels",
        "cepvp" => "cepvp",
    ];

    public function onLoad(): void
    {
        $cmds = ["enchant", "effect", "me", "title", "kill", "gamemode", "tell"];
        foreach ($cmds as $c) {
            if ($cm = $this->getServer()->getCommandMap()->getCommand($c)) $this->getServer()->getCommandMap()->unregister($cm);
        }
        self::$instance = $this;
    }

    /**
     * @param string $message
     * @param World  $world
     */
    public function sendMessageToPvPWorlds(string $message,World $world): void
    {
        if($world !=MAIN::CEPVP_WORLD || $world !=MAIN::POTPVP_WORLD) {
            $levelp = $world->getPlayers();
            foreach ($levelp as $p) {
                $p->sendMessage($message);
            }
        }
    }

    /**
     * @return Main
     */
    public static function getInstance(): Main
    {
        return self::$instance;
    }

    /**
     * @param Player $player
     */
    public function transferToLobby(Player $player): void
    {
        $player->transfer("");
        $this->getLogger()->info("§a" . $player->getName() . " §eis transferring to §bLobby");
    }

    /**
     * @param Player $player
     * @param string $server
     */
    public function transfer(Player $player, string $server): void
    {
        $map = [
            "factions" => 19136,
            "minigames" => 19133,
            "sb_red" => 19134,
            "sb_blue" => 19137,
            "sb_green" => 19135,
            "sb_red_og" => 19138
        ];
        $player->transfer("", $map[$server]);
        $this->getLogger()->info("§a" . $player->getName() . " §eis transferring to §b" . $server);
    }

    public function onEnable(): void
    {
        $this->getServer()->getWorldManager()->setAutoSave(true);
        $this->registerConfigs();
        $this->registerArenaManagers();
        $this->registerDatabase();
        $this->setBackup();
        $this->setStaffApi();
        $this->setPermsApi();
        $this->setGandalf();
        $this->setCPS();
        $this->setCapes();
        $this->registerManagers();
        $this->setDeathMessages();
        $this->setItems();
        $this->setTime();
        $this->setFormFunctions();
        $this->setEventListener();
        $this->registerCommands();
        $this->registerEntities();
        $this->registerItems();
        $this->registerTasks();
        $this->registerEnchantments();
        $this->loaded = true;
        $this->getLogger()->info(TextFormat::AQUA . "Practice-Core " . TextFormat::YELLOW . "has been enabled!");
    }

    public function onDisable(): void
    {
        $this->getLogger()->info(TextFormat::RED . "Disabling Core!");
        $this->restarting = true;
        if ($this->loaded) {
            $this->saveConfigs();
            $this->clearAllEntities();
        }
//        if (!$this->getServer()->isRunning()) {
//            foreach ($this->getServer()->getOnlinePlayers() as $player) {
//                $player->transfer("play.fallentech.io", "19132", "Transferring to lobby");
//            }
//        }
        $this->closeConnection();
        $this->getLogger()->info(TextFormat::AQUA . "Practice-Core " . TextFormat::RED . "has been disabled!");
    }

    private function setBackup(): void
    {
        $this->backup = new Backup($this, $this->getConfig()->get('database')['mysql']);
        Backup::check();
    }

    public function setCapes(): void
    {
        $dir = $this->getDataFolder() . "capes/"; // for replace below
        foreach (glob($this->getDataFolder() . "capes/*.png") as $file) {
            $file = str_replace($dir, "", $file);
            $name = substr($file, 0, -4);
            self::$capes[$name] = Utils::getCapeData($dir . $file);
        }
    }

    private function closeConnection(): void
    {
        if (isset($this->connector)) {
            $this->connector->waitAll();
            if ($this->loaded) {
                $this->checkLeaderBoards();
                $this->connector->waitAll();
            }
            $this->connector->close();
        }
    }

    /**
     * @param Entity $entity
     * @return false|int|string
     */
    public function needsUpdating(Entity $entity): bool|int|string
    {
        return array_search(TextFormat::clean(strtolower($this->getDisplayForSlapper($entity))), self::SLAPPER_RESERVED_NAMES, true);
    }

    /**
     * @param Entity $entity
     * @return false|int|string
     */
    public function getDisplayForSlapper(Entity $entity): bool|int|string
    {
        $exploded = preg_split('/\r\n|\r|\n/', $entity->getNameTag());
        return $exploded[0];
    }

    public function displayType(): void
    {
        $level = $this->getServer()->getWorldManager()->getDefaultWorld();
        foreach ($level->getEntities() as $entity) {
            if ($entity instanceof SlapperHuman) {
                if (empty($entity->getNameTag()) || ($type = $this->needsUpdating($entity)) === false) continue;
                $display = $this->getDisplayForSlapper($entity);
                if ($type === "potpvp") {
                    $display .= "\n§aPlaying: §f" . count($this->potpvp);
                } elseif ($type === "duel") {
                    $display .= "\n§aPlaying: §f" . $this->manager->getDuelArenaManager()->getPlayingCount();
                    $display .= "\n§eQueue: §f" . $this->manager->getDuelArenaManager()->getQueueCount();
                } elseif ($type == "cepvp") {
                    $display .= "\n§aPlaying: §f". count($this->cepvp);
                }

                $entity->setNameTag($display);
            }
        }
    }

    /**
     * @param Player $player
     * @return bool
     */
    public function hasOp(Permissible $player): bool
    {
        return $player->hasPermission(DefaultPermissions::ROOT_OPERATOR);
    }

    public function checkLeaderBoards(): void
    {
        if ($this->resetweekly) $this->resetLeaderboards("weekly");
        if ($this->resetmonthly) $this->resetLeaderboards("monthly");
    }

    /**
     * @param string $title
     * @param string $msg
     * @param string $content
     * @param string $webhook
     * @param string|null $color
     */
    public function sendDiscordMessage(string $title, string $msg, string $content, string $webhook, ?string $color = null): void
    {
        if ($this->config["local"]) return;
        $color = $color ?? "00FFFF";
        $msg .= "\nServer - $this->server";
        $curlopts = [
            "embeds" => [["title" => $title, "description" => $msg, "color" => hexdec($color)]],
            "content" => $content,
        ];
        $this->getServer()->getAsyncPool()->submitTask(new SendDiscord($webhook, serialize($curlopts)));
    }

    /**
     * @param string $type
     */
    public function resetLeaderboards(string $type): void
    {
        $this->connector->executeGeneric("mg.leaderboards.reset.$type");
    }

    public function setPermsApi(): void
    {
        $this->permsapi = $this->getServer()->getPluginManager()->getPlugin("PermsX")->getApi();
    }

    public function setCPS(): void
    {
        $this->cps = $this->getServer()->getPluginManager()->getPlugin("PreciseCpsCounter");
    }

    public function setFormFunctions(): void
    {
        $this->formfunc = new FormFunctions($this);
    }

    /**
     * @return FormFunctions
     */
    public function getFormFunctions(): FormFunctions
    {
        return $this->formfunc;
    }

    public function setStaffApi(): void
    {
        $this->staffapi = $this->getServer()->getPluginManager()->getPlugin("APIStaff")->getApi();
    }

    public function setGandalf(): void
    {
        $this->gandalf = $this->getServer()->getPluginManager()->getPlugin("Gandalf");
    }

    public function registerEntities(): void
    {
        $count = 0;
        foreach (self::ENTITIES as $entityData) {

            $count++;
        }
        $this->getLogger()->info("§7- Registered $count entity(s)");
    }

    public function registerItems(): void
    {
        $if = new IFactory();
        $if->init();
    }

    public function setTime(): void
    {
        foreach ($this->getServer()->getWorldManager()->getWorlds() as $world) {
            $world->setTime(World::TIME_MIDNIGHT);
            $world->stopTime();
        }
    }

    public function registerTasks(): void
    {
        $this->getScheduler()->scheduleDelayedRepeatingTask(new MinuteTask($this), 1200, 1200);
        $this->getScheduler()->scheduleDelayedRepeatingTask(new SecondTask($this), 20, 20);
        $this->getScheduler()->scheduleDelayedRepeatingTask(new EffectTask($this), 100, 100);

        $this->getScheduler()->scheduleRepeatingTask(new ClosureTask(function() /*use ($enchMap)*/ : void{
            foreach(self::$crossbowLoadData as $name => $bool){
                $player = $this->getServer()->getPlayerExact($name);
                if($player !== null){
                    $itemInHand = $player->getInventory()->getItemInHand();
                    if($itemInHand instanceof Crossbow){
                        //$quickCharge = $itemInHand->getEnchantmentLevel($enchMap->fromId(EnchantmentIds::QUICK_CHARGE));
                        $time = $player->getItemUseDuration();
//                        if($time >= 24 - $quickCharge * 5){
//                            $itemInHand->onReleaseUsing($player);
//                            $player->getInventory()->setItemInHand($itemInHand);
//                            unset(self::$crossbowLoadData[$name]);
//                        }
                    }else{
                        unset(self::$crossbowLoadData[$name]);
                    }
                }else{
                    unset(self::$crossbowLoadData[$name]);
                }
            }
        }), 1);
    }

    public function setItems(): void
    {
        $this->items = [
            "leave" => ["name" => "§o§cTap to Leave Queue §r§7[Use]", "id" => 35],
            "leavegame" => ["name" => "§o§cHold to Leave Game§r", "id" => 35],
            "goldenhead" => ["name" => "§l§6Golden Head§r", "id" => 397],
            "scenario" => ["name" => "§o§eUHC Scenarios§r\n§aTap to use§r", "id" => 340],
            "spectate" => ["name" => "§l§aSpectate players§r", "id" => 345],
            "arsp" => ["name" => "§r§eSpectate Ongoing Match §r§7[Use]", "id" => 455], // hub
            "profile" => ["name" => "§r§dProfile Menu §r§7[Use]", "id" => 403], // hub
            "titles" => ["name" => "§r§bTitles Menu §r§7[Use]", "id" => 421], // hub
            "invite" => ["name" => "§r§6Duel Invite §r§7[Use]", "id" => 399], // hub
            "selector" => ["name" => "§r§aGame Selector §r§7[Use]", "id" => 345], // hub
            "hide" => ["name" => "§r§aShow§7/§cHide §6Players §r§7[Use]", "id" => 369], // hub
        ];
        $this->ranks = [
            ["name" => "Fighter", "level" => 5],
            ["name" => "Hero", "level" => 10],
            ["name" => "Warrior", "level" => 15],
            ["name" => "Champion", "level" => 20],
            ["name" => "Guardian", "level" => 25],
            ["name" => "Paladin", "level" => 30],
            ["name" => "Assassin", "level" => 35],
            ["name" => "Mercenary", "level" => 40],
            ["name" => "Warlord", "level" => 45],
            ["name" => "Emperor", "level" => 50],
        ];
    }

    /**
     * @param string $type
     * @param int $damage
     * @param int $count
     * @return Item|null
     */
    public function giveItem(string $type, int $damage = 0, int $count = 1): ?Item
    {
        if (!isset($this->items[$type])) return null;
        $item = ItemFactory::getInstance()->get($this->items[$type]["id"], $damage, $count);
        $item->setCustomName($this->items[$type]["name"]);
        return $item;
    }

    public function setDeathMessages(): void
    {
        $this->deathmessages = [
            "§a{player1} §bgot rekt by §a{player2}",
            "§a{player1} §bgot tossed by §a{player2}",
            "§a{player1} §bwas oofed by §a{player2}",
            "§a{player1} §bgot nae naed on by §a{player2}",
            "§a{player1} §bgot clapped by §a{player2}",
            "§a{player1} §btook the L from §a{player2}",
            "§a{player1} §bgot roasted by §a{player2}",
            "§a{player1} §bwas smacked by §a{player2}",
            "§a{player1} §bwas bamboozled by §a{player2}",
            "§a{player1} §bgot spanked by §a{player2}",
            "§a{player1} §bgot railed by §a{player2}"
        ];
    }

    /**
     * @param Player $player
     * @return string
     */
    public function getPots(Player $player): string
    {
        $count = 0;
        if ($player->getInventory() === null) return "0 Pots";
        foreach ($player->getInventory()->getContents() as $item) {
            if ($item->getId() === ItemIds::SPLASH_POTION and $item->getMeta() === PotionTypeIds::STRONG_HEALING) ++$count;
        }
        return $count . " Pots";
    }

    public function registerConfigs(): void
    {
        $files = array(
            "config" => "config.yml",
            "msgs" => "join.yml",
        );
        foreach ($files as $var => $file) {
            if (!file_exists($this->getDataFolder() . $file)) {
                @mkdir($this->getDataFolder());
                file_put_contents($this->getDataFolder() . $file, $this->getResource($file));
            }
            $this->$var = (new Config($this->getDataFolder() . $file, Config::YAML, array()))->getAll();
        }
        if (file_exists($this->getDataFolder() . "timings.sl")) {
            $this->cooldowns = unserialize(file_get_contents($this->getDataFolder() . "timings.sl"));
        }
        $this->setCoolDowns();
    }

    /**
     * @return DataConnector
     */
    public function getConnector(): DataConnector
    {
        return $this->connector;
    }

    /**
     * @return Title
     */
    public function getTitle(): Title
    {
        return $this->title;
    }

    /**
     * @return UserManager
     */
    public function getUserManager(): UserManager
    {
        return $this->userManager;
    }

    public function clearAllEntities(): void
    {
        foreach ($this->getServer()->getWorldManager()->getWorlds() as $world) {
            foreach ($world->getEntities() as $entity) {
                if (!$entity instanceof Human) {
                    $entity->close();
                }
            }
        }
    }

    public function setEventListener(): void
    {
        new EventListener($this);
    }

    /**
     * @return Manager
     */
    public function getManager(): Manager
    {
        return $this->manager;
    }

    public function registerArenaManagers(): void
    {
        $this->manager = new Manager($this);
        $this->manager->init();
    }

    public function registerDatabase(): void
    {
        $this->connector = $connector = libasynql::create($this, $this->config['database'], ['mysql' => 'mysql.sql']);

        $connector->executeGeneric(Queries::STATS_INIT);
        $connector->executeGeneric(Queries::DUEL_INIT);
        $connector->executeGeneric(Queries::LEADERBOARDS_INIT);
        $connector->waitAll();
    }

    public function registerCommands(): void
    {
        $cf = new CommandFactory($this);
        $cf->init();
    }

    public function registerManagers(): void
    {
        $this->title = new Title($this);
        $this->userManager = new UserManager($this);
        $this->evFunctions = new EvFunctions($this);
        $this->pm = new ParticleManager($this);
    }

    /**
     * @return ParticleManager
     */
    public function getParticleManager(): ParticleManager
    {
        return $this->pm;
    }

    /**
     * @return EvFunctions
     */
    public function getEvFunctions(): EvFunctions
    {
        return $this->evFunctions;
    }

    public function saveConfigs(): void
    {
        if (count($this->cooldowns) > 0) {
            file_put_contents($this->getDataFolder() . "timings.sl", serialize($this->cooldowns));
        }
    }

    public function getTop3Weekly(): void
    {
        $this->connector->executeSelect(Queries::LEADERBOARDS_TOP_3_WEEKLY, [], function (array $rows): void {
            foreach ($rows as $row) {
                $this->getTitle()->add($row['player'], 11);
                $this->getTitle()->add($row['player'], 13);
                if (($player = $this->getServer()->getPlayerExact($row['player'])) instanceof Player) {
                    $this->sendMessage($player, "§aCongratulations! You were in Most Points per week Leaderboard this week!");
                }
            }
        });
    }

    public function getTop3Monthly(): void
    {
        $this->connector->executeSelect(Queries::LEADERBOARDS_TOP_3_MONTHLY, [], function (array $rows): void {
            foreach ($rows as $row) {
                $this->getTitle()->add($row['player'], 12);
                $this->getTitle()->add($row['player'], 14);
                if (($player = $this->getServer()->getPlayerExact($row['player'])) instanceof Player) {
                    $this->sendMessage($player, "§aCongratulations! You were in Most Points per month Leaderboard this month!");
                }
            }
        });
    }

    /**
     * @param string $name
     * @return bool
     */
    public function isTrusted(string $name): bool
    {
        return in_array(strtolower($name), ["infern101", "infernus101", "dr derpwhiskers"], true);
    }

    /**
     * @param Player $player
     * @param int $max
     * @return false|int|mixed
     */
    public function isInCombat(Player $player, int $max = 10): mixed
    {
        if (isset($this->combatlog[$player->getName()])) {
            $time = $this->combatlog[$player->getName()];
            if (($left = time() - $time) < $max) {
                return $max - $left;
            }
        }
        return false;
    }

    /**
     * @param string $name
     * @return string
     */
    public function getPlayerOS(string $name): string
    {
        return isset($this->os[$name]) ? Utils::getOS($this->os[$name]) : "N/A";
    }

    /**
     * @param Player $player
     * @param string $message
     */
    public function sendMessage(Player $player, string $message = ""): void
    {
        $player->sendMessage(self::PREFIX . $message);
    }

    public function setCoolDowns(): void
    {
        if (!isset($this->cooldowns['weekly'])) $this->cooldowns['weekly'] = 24 * 60 * 7;
        if (!isset($this->cooldowns['monthly'])) $this->cooldowns['monthly'] = 24 * 60 * 30;
    }

    /**
     * @param String $type
     * @return string
     */
    public function getDaysLeft(string $type): string
    {
        if (isset($this->cooldowns['weekly'])) {
            if ($type == 'weekly') {
                $days = floor($this->cooldowns['weekly'] / 1440);
                if (($modulo = $this->cooldowns['weekly'] % 1440) != 0) return $days . " days and " . floor($modulo / 60) . " hrs";
                else   return $days . " days";
            }
        }
        if (isset($this->cooldowns['monthly']) && $type === 'monthly') {
            $days = floor($this->cooldowns['monthly'] / 1440);
            if (($modulo = $this->cooldowns['monthly'] % 1440) != 0) return $days . " days and " . floor($modulo / 60) . " hrs";
            else   return $days . " days";
        }
        return "0";
    }

    /**
     * @param int $seconds
     * @param bool $spaced
     * @return string
     */
    public function getTimePlayed(int $seconds, bool $spaced = false): string
    {
        try {
            $dtF = new DateTime('@0');
            $dtT = new DateTime("@$seconds");
            return ($spaced) ? $dtF->diff($dtT)->format('%ady %hhr %imn') : $dtF->diff($dtT)->format('%ady%hhr%imn');
        } catch (Exception) {
            return "null";
        }
    }

    /**
     * @param string $msg
     * @return void
     */
    public function sendStaffMessage(string $msg): void
    {
        foreach ($this->getServer()->getOnlinePlayers() as $player) {
            if ($this->staffapi->isSoftStaff($player->getName())) {
                $player->sendMessage($msg);
            }
        }
    }

    /**
     * @param Player $player
     */
    public function teleportToSpawn(Player $player): void
    {
        $player->teleport($this->getServer()->getWorldManager()->getDefaultWorld()->getSpawnLocation(), 0, 0);
    }

//    /**
//     * @param Player $player
//     */
//    public function addStrike(Player $player): void
//    {
//        $pos = $player->getPosition();
//        $light2 = AddEntityPacket::create(Entity::nextRuntimeId(), 1, EntityIds::LIGHTNING_BOLT, $player->getPosition()->asVector3(), null, $player->getLocation()->getPitch(), $player->getLocation()->getYaw(), 0.0, 0.0, [], [], new PropertySyncData([], []), []);
//        $block = $player->getWorld()->getBlock($player->getPosition()->floor()->down());
//        $particle = new BlockBreakParticle($block);
//        $player->getWorld()->addParticle($pos, $particle, $player->getWorld()->getPlayers());
//        $sound2 = PlaySoundPacket::create("ambient.weather.thunder", $pos->getX(), $pos->getY(), $pos->getZ(), 1, 1);
//        $this->getServer()->broadcastPackets($player->getWorld()->getPlayers(), [$light2, $sound2]);
//    }

    public function registerEnchantments(): void
    {
        $this->enchFactory = new EnchantFactory($this);
        $this->enchFactory->init();
        $this->enchantments = $this->enchFactory->getEnchants();
    }

    /**
     * @return array
     */
    public function getEnchantments(): array
    {
        return $this->enchantments;
    }

    /**
     * @param Vector3 $pos
     * @param World $level
     * @return Entity|null
     */
    public function createTNT(Vector3 $pos, World $level): Entity|null
    {
        $mot = (new Random())->nextSignedFloat() * M_PI * 2;

        $ctag = new CompoundTag();
        $ctag->setTag("Pos", new ListTag([
            new DoubleTag($pos->getFloorX() + 0.5),
            new DoubleTag($pos->getFloorY()),
            new DoubleTag($pos->getFloorZ() + 0.5)
        ]));

        $ctag->setTag("Motion", new ListTag([
            new DoubleTag(-sin($mot) * 0.02),
            new DoubleTag(0.2),
            new DoubleTag(-cos($mot) * 0.02)
        ]));

        $ctag->setTag("Rotation", new ListTag([
            new FloatTag(0),
            new FloatTag(0),
        ]));

        $ctag->setTag("Fuse", new ShortTag(80));

        $entity = new PrimedTNT(EntityDataHelper::parseLocation($ctag, $level), $ctag);
        $entity->spawnToAll();

        return $entity;
    }

    /**
     * @param Player $player
     * @param int    $damage
     */
    public function strikeLightning(Player $player, int $damage): void
    {
        $location = $player->getLocation();
        $lightning = new AddActorPacket();
        $lightning->actorUniqueId = Entity::nextRuntimeId();
        $lightning->actorRuntimeId = $lightning->actorUniqueId;
        $lightning->type = 'minecraft:lightning_bolt';
        $lightning->position = $location->asVector3();
        $lightning->motion = null;
        $lightning->pitch = $location->getPitch();
        $lightning->yaw = $location->getYaw();
        $lightning->headYaw = 0.0;
        $lightning->attributes = [];
        $lightning->metadata = [];
        $lightning->syncedProperties = new PropertySyncData([], []);
        $lightning->links = [];

        $thunder = new PlaySoundPacket();
        $thunder->soundName = 'ambient.weather.thunder';
        $thunder->x = $location->getX();
        $thunder->y = $location->getY();
        $thunder->z = $location->getZ();
        $thunder->volume = 1;
        $thunder->pitch = 1;
        $player->getNetworkSession()->sendDataPacket($lightning);
        $player->getNetworkSession()->sendDataPacket($thunder);
        foreach ($player->getViewers() as $viewer) {
            $viewer->getNetworkSession()->sendDataPacket($lightning);
            $viewer->getNetworkSession()->sendDataPacket($thunder);
        }
        foreach ($location->getWorld()->getNearbyEntities(new AxisAlignedBB($location->getFloorX() - ($radius = 5), $location->getFloorY() - $radius, $location->getFloorZ() - $radius, $location->getFloorX() + $radius, $location->getFloorY() + $radius, $location->getFloorZ() + $radius), $player) as $e) {
            if ($e instanceof Player && $e->getName() !== $player->getName()) {
                $e->attack(new EntityDamageEvent($e, EntityDamageEvent::CAUSE_MAGIC, $damage));
            }
        }
    }

}
