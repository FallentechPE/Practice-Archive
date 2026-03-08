<?php


namespace UHC\UI;


use jojoe77777\FormAPI\CustomForm;
use jojoe77777\FormAPI\ModalForm;
use jojoe77777\FormAPI\SimpleForm;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use UHC\duel\DuelArena;
use UHC\EvFunctions;
use UHC\Main;

class FormFunctions
{

    /** @var Main */
    private Main $pl;

    /**
     * FormFunctions constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->pl = $plugin;
    }

    /**
     * @param int $wins
     * @param int $total
     * @return string
     */
    public function getWinRate(int $wins, int $total): string
    {
        if ($total == 0) return 0;
        $per = ($wins / $total) * 100;
        if ($per > 100) return 100;
        return number_format($per, 2);
    }

    /**
     * @param Player $player
     * @param string $msg
     * @param string $funcName
     * @param array $args
     */
    public function sendResultForm(Player $player, string $msg, string $funcName, array $args = []): void
    {
        $this->sendModalForm($player, "§6Result", $msg, ["§2Go back", "§cExit"], function (Player $player, ?bool $data) use ($funcName, $args) {
            if ($data) {
                assert(method_exists($this, $funcName));
                array_unshift($args, $player);
                call_user_func_array(array($this, $funcName), $args);
            }
        });
    }

    /**
     * @param Player $player
     * @param string $title
     * @param string $content
     * @param array $buttons
     * @param callable $func
     */
    public function sendModalForm(Player $player, string $title, string $content, array $buttons, callable $func): void
    {
        $form = new ModalForm($func);
        $form->setTitle($title);
        $form->setContent($content);
        $form->setButton1($buttons[0]);
        $form->setButton2($buttons[1]);
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $title
     * @param string $content
     * @param array $buttons
     * @param callable $func
     */
    public function sendSimpleForm(Player $player, string $title, string $content, array $buttons, callable $func): void
    {
        $form = new SimpleForm($func);
        $form->setTitle($title);
        $form->setContent($content);
        foreach ($buttons as $btn) $form->addButton($btn);
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     */
    public function sendGameSelectorMenu(Player $player): void
    {
        if (($this->pl->getManager()->getPlayerArena($player)) != null) {
            $player->sendMessage('You are already in an arena!');
            return;
        }
        $buttons = [];
        $playing = $this->pl->getManager()->getDuelArenaManager()->getPlayingCount();
        $queue = $this->pl->getManager()->getDuelArenaManager()->getQueueCount();
        $buttons[] = "§a§lDuels§r\n§8Playing: §f$playing §8Queue: §f$queue";
        $playing = count($this->pl->potpvp);
        $buttons[] = "§e§lPotPvP§r\n§8Playing: §f$playing";
        $playing = count($this->pl->cepvp);
        $buttons[] = "§4§lCePvP§r\n§8Playing: §f$playing";
        $buttons[] = "§c§lBack to Spawn§r";
        $func = function (Player $player, ?int $data): void {
            if ($data !== null) {
                switch ($data) {
                    case 0:
                        $this->sendDuelTypeMenu($player);
                        break;
                    case 1:
                        $this->pl->getManager()->joinPotPvP($player);
                        break;
                    case 2:
                        $this->pl->getManager()->joinCePvP($player);
                        break;
                    case 3:
                        $this->pl->teleportToSpawn($player);
                        $player->sendMessage("§eWarped to Spawn!");
                        break;
                    default:
                        break;
                }
            }
        };
        $this->sendSimpleForm($player, "§bGame Selector", "Choose a Game to join -", $buttons, $func);
    }

    /**
     * @param Player $player
     */
    public function sendSpectateGameMenu(Player $player): void
    {
        $buttons = $game = [];
        $buttons[] = "§aDuel";
        $game[] = "duel";
        $func = function (Player $player, ?int $data) use ($game): void {
            if ($data !== null && isset($game[$data])) {
                $this->sendArenaMenu($player, $game[$data]);
            }
        };
        $this->sendSimpleForm($player, "§bGame Menu", "Choose a game to spectate -", $buttons, $func);
    }

    /**
     * @param Player $player
     */
    public function sendPrefMenu(Player $player): void
    {
        $form = new CustomForm(null);
        $form->setTitle("Preferences");
        $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
        $pref = $user->getPref();
        $form->addToggle("Enable Server Capes", $pref->capes_enabled);
        $form->addToggle("Night Mode", $pref->night_mode);
        $form->addToggle("Broadcast Join Msg", $pref->welcome_msg);
        $form->addToggle("Scoreboard", $pref->scoreboard_enabled);
        $form->addDropdown("CE Activation", ["None", "Popup", "Message"], $pref->ce_act_type);

        $func = function (Player $player, ?array $data) use ($user): void {
            if ($data === null) return;

            $user->getPref()->capes_enabled = $data[0];
            if ($data[0]) {
                $this->pl->getEvFunctions()->checkCape($player);
            } else {
                EvFunctions::addCape($player, 'none');
            }
            $user->getPref()->night_mode = $data[1];
            if ($data[1]) {
                $this->pl->turnOffNight[$player->getName()] = true;
                $player->getEffects()->remove(VanillaEffects::NIGHT_VISION());
            } else {
                if (!$player->getEffects()->has(VanillaEffects::NIGHT_VISION())) {
                    $player->getEffects()->add(new EffectInstance(VanillaEffects::NIGHT_VISION(), 200 * 60 * 20, 3, false));
                }
            }
            $user->getPref()->welcome_msg = $data[2];
            $user->getPref()->scoreboard_enabled = $data[3];
            $user->getPref()->ce_act_type = $data[4];
            $user->updateStats();

            $player->sendMessage(TextFormat::GREEN . "Server Preferences saved!");
        };
        $form->setCallable($func);
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     * @param string $type
     */
    public function sendArenaMenu(Player $player, string $type): void
    {
        $buttons = $arenas = [];
        if ($type == 'duel') {
            foreach ($this->pl->getManager()->getDuelArenaManager()->arenas as $arena) {
                if ($arena->inGameStatus) {
                    $buttons[] = ucfirst($arena->getName());
                    $arenas[] = $arena;
                }
            }
        }
        $func = function (Player $player, ?int $data) use ($arenas) : void {
            if ($data !== null && isset($arenas[$data])) {
                $selected = $arenas[$data];
                if ($selected instanceof DuelArena) {
                    if ($selected->inGameStatus) {
                        if (!isset($selected->allPlayers[$player->getName()])) {
                            if (count($selected->players) > 1) {
                                $player->setHealth(20);
                                $player->getHungerManager()->setFood(20);
                                $player->getXpManager()->setCurrentTotalXp(0);
                                $player->setGamemode(GameMode::SPECTATOR());
                                $effect = new EffectInstance(VanillaEffects::NIGHT_VISION(), 555555 * 20, 1, false);
                                $player->getEffects()->add($effect);
                                $this->pl->getManager()->clearInv($player);
                                $player->getInventory()->setHeldItemIndex(0);
                                $player->getInventory()->setItem(4, $this->pl->giveItem("spectate"));
                                $player->getInventory()->setItem(8, $this->pl->giveItem("leavegame", mt_rand(1, 10)));
                                $selected->spectators[$player->getName()] = $player;
                                $selected->allPlayers[$player->getName()] = $player;
                                $target = $selected->players[array_rand($selected->players)];
                                $player->teleport($target->getPosition());
                            } else {
                                $player->sendMessage("§cMatch ended!");
                            }
                        } else {
                            $player->sendMessage("§cAlready spectating that arena!");
                        }
                    } else {
                        $player->sendMessage("§cThat arena is offline now!");
                    }
                }
            }
        };
        $this->sendSimpleForm($player, "§bArena Menu", "Choose an arena to spectate -", $buttons, $func);
    }


    /**
     * @param Player $player
     */
    public function sendTitleMenu(Player $player): void
    {
        $buttons = ["§fUnequip Title"];
        $title = $this->pl->getTitle();
        foreach ($title->titles as $id => $data) {
            if ($title->isCompleted($player, $id)) $buttons[] = "§a" . TextFormat::clean($data["title"]);
            else    $buttons[] = "§c" . TextFormat::clean($data["title"]);
        }
        $func = function (Player $player, ?int $data): void {
            if ($data !== null) {
                if ($data === 0) {
                    $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
                    $user->setSelectedTitle(-1);
                    $this->pl->sendMessage($player, "§aUnequipped Title succesfully!");
                } else {
                    $this->sendTitleInfo($player, --$data);
                }
            }
        };
        $this->sendSimpleForm($player, "§aTitle Menu", "Choose a Title -", $buttons, $func);
    }

    /**
     * @param Player $player
     * @param int $id
     */
    public function sendTitleInfo(Player $player, int $id): void
    {
        $title = $this->pl->getTitle();
        $func = function (Player $player, ?bool $data) use ($title, $id) : void {
            if ($data !== null) {
                if ($data) {
                    if (!$title->isCompleted($player, $id)) {
                        $this->sendResultForm($player, "§cYou havent achieved that Title's goal yet!\n§aGoal - §f{$title->titles[$id]["goal"]}\n§6Progress: §f{$title->progress($player, $id)}/{$title->titles[$id]["count"]}", "sendTitleMenu");
                    } else {
                        $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
                        $user->setSelectedTitle($id);
                        $player->sendMessage(Main::PREFIX . "§bSuccessfully equipped §a{$title->titles[$id]["title"]} §bTitle!");
                    }
                } else {
                    $this->sendTitleMenu($player);
                }
            }
        };
        $this->sendModalForm($player, "§lTitle Info:", "§aGoal - §f" . $title->titles[$id]["goal"], ["Equip Title", "Go Back"], $func);
    }

    /**
     * @param Player $player
     */
    public function sendProfileMenu(Player $player): void
    {
        if (($this->pl->getManager()->getPlayerArena($player)) != null) {
            $player->sendMessage('You are in an arena!');
            return;
        }
        $func = function (Player $player, ?int $data): void {
            if ($data !== null) {
                switch ($data) {
                    case 0:
                        $this->sendProfileView($player, $player->getName());
                        break;
                    case 1:
                        $this->sendProfileInput($player);
                        break;
                    default:
                        break;
                }
            }
        };
        $this->sendSimpleForm($player, "§bProfile Menu", "Choose an option -", ["§a§lYour Profile", "§e§lOther's Profile"], $func);
    }

    /**
     * @param Player $player
     * @param $arena
     */
    public function sendLeaveConfirm(Player $player, $arena): void
    {
        $func = function (Player $player, ?bool $data) use ($arena) : void {
            if ($data) {
                if (isset($arena->spectators[$player->getName()])) {
                    unset($arena->allPlayers[$player->getName()]);
                    if (isset($arena->inGamePlayers[$player->getName()])) unset($arena->inGamePlayers[$player->getName()]);
                    unset($arena->spectators[$player->getName()]);
                    $this->pl->getManager()->resetPlayer($player);
                    $this->pl->getManager()->setHubItems($player);
                    $this->pl->teleportToSpawn($player);
                }
            }
        };
        $this->sendModalForm($player, "§6§lConfirm:", "Do you want to leave the current arena?", ["Yes", "No"], $func);
    }

    /**
     * @param Player $player
     */
    public function sendDuelInviteMenu(Player $player): void
    {
        $buttons = $invite = [];
        foreach ($this->pl->getServer()->getOnlinePlayers() as $iplayer) {
            if (($user = $this->pl->getUserManager()->getOnlineUser($iplayer->getName())) !== null) {
                if ($user->getArena() === null and $user->getPlayer()->getXuid() !== $player->getXuid()) {
                    $buttons[] = "§f" . $iplayer->getDisplayName() . "\n§8Duel Win Rate: §f" . $this->getWinRate($user->getDuelWon(), $user->getDuelPlayed()) . "%%";
                    $invite[] = $iplayer->getName();
                }
            }
        }
        $func = function (Player $player, ?int $data) use ($invite) : void {
            if ($data !== null && isset($invite[$data])) {
                $this->sendDuelInviteTypeMenu($player, $invite[$data]);
            }
        };
        $this->sendSimpleForm($player, "§6Duel Invite", "Available Players to duel -", $buttons, $func);
    }

    /**
     * @param Player $player
     * @param string $invited
     */
    public function sendDuelInviteTypeMenu(Player $player, string $invited): void
    {
        $buttons = ["Classic", "NoDebuff", "Combo", "Gapple"];
        $func = function (Player $player, ?int $data) use ($buttons, $invited) : void {
            if ($data !== null && isset($buttons[$data])) {
                $atype = $buttons[$data];
                $type = strtolower($buttons[$data]);
                if (($iplayer = $this->pl->getServer()->getPlayerExact($invited)) instanceof Player) {
                    $user = $this->pl->getUserManager()->getOnlineUser($iplayer->getName());
                    if ($user->getArena() !== null) {
                        $this->sendResultForm($player, "Player is in an arena now", "sendDuelInviteMenu");
                        return;
                    }
                    if (isset($this->pl->duelinv[$iplayer->getName()])) {
                        if ($this->pl->duelinv[$iplayer->getName()]["dueler"] === $player->getName()) {
                            if ($this->pl->duelinv[$iplayer->getName()]["time"] > time()) {
                                $this->sendResultForm($player, "§cError: §fYou have already invited that player! Please wait 30 secs.", "sendDuelInviteMenu");
                                return;
                            }
                        }
                    }
                    $this->pl->sendMessage($iplayer, "§a{$player->getDisplayName()} §ehas invited you to a §6$atype §eDuel! §aType /duel accept to accept, /duel deny to deny!\n§eYou have 30 seconds to respond!");
                    $this->pl->sendMessage($player, "§eInvited §a{$iplayer->getDisplayName()} §eto §6$atype §eDuel successfully! §aThey have 30 seconds to respond.");
                    $this->pl->duelinv[$iplayer->getName()] = ["dueler" => $player->getName(), "time" => time() + 30, 'type' => $type];
                } else {
                    $this->sendResultForm($player, "Player isnt online anymore", "sendDuelInviteMenu");
                }
            }
        };
        $this->sendSimpleForm($player, "§aDuel `$invited`", "Choose a Duel type -", $buttons, $func);
    }

    /**
     * @param Player $player
     */
    public function sendDuelTypeMenu(Player $player): void
    {
        if (($this->pl->getManager()->getPlayerArena($player)) !== null) {
            $player->sendMessage('You are in an arena!');
            return;
        }
        $allqueue = array_count_values($this->pl->getManager()->getDuelArenaManager()->queue);
        $types = ["classic", "nodebuff", "combo", "gapple"];
        $buttons = [
            "§fClassic\n§8Queue - §6" . ($allqueue['classic'] ?? 0),
            "§fNo Debuff\n§8Queue - §6" . ($allqueue['nodebuff'] ?? 0),
            "§fCombo\n§8Queue - §6" . ($allqueue['combo'] ?? 0),
            "§fGapple\n§8Queue - §6" . ($allqueue['gapple'] ?? 0),
            "§8Back"
        ];
        $func = function (Player $player, ?int $data) use ($types) : void {
            if ($data !== null) {
                if (isset($types[$data])) {
                    $this->pl->getManager()->joinDuelQueue($player, $types[$data]);
                } else {
                    $this->sendGameSelectorMenu($player);
                }
            }
        };
        $this->sendSimpleForm($player, "§aDuels", "Choose a Duel type -", $buttons, $func);
    }

    /**
     * @param Player $player
     * @param string $name
     */
    public function sendProfileView(Player $player, string $name): void
    {
        $form = new CustomForm(null);
        $name2 = ucfirst($name);
        $form->setTitle(TextFormat::AQUA . TextFormat::BOLD . $name2 . "'s Profile");
        $iplayer = $this->pl->getServer()->getOfflinePlayer(strtolower($name));
        $rank = $this->pl->permsapi->getUserGroup($name)->getName();
        if (($user = $this->pl->getUserManager()->getUser($name)) !== null) {
            $online = $user->isOnline();
            $streak = $user->getStreak();
            $level = $user->getLevel();
            $points = $user->getPoints();
            $npoints = $user->getPointsNeeded();
            $kills = $user->getKills();
            $deaths = $user->getDeaths();
            $timeplayed = $user->getTimePlayed();
            $elo = $user->getElo();
            $duelplayed = $user->getDuelPlayed();
            $duelwon = $user->getDuelWon();
            $wpoints = $user->getWeekly();
            $mpoints = $user->getMonthly();
        } else return;
        $date = "";
        $time = "";
        if (!$online) {
            $date = date("l, F j, Y", (int) (($last = $iplayer->getLastPlayed() / 1000)));
            $time = date("h:ia", (int) $last);
        }
        if ($kills > 0 && $deaths > 0) {
            $kdr = round($kills / $deaths);
        } else {
            $kdr = 'N/A';
        }
        $form->addLabel(TextFormat::GOLD . "Name: " . TextFormat::WHITE . $name2);
        $form->addLabel(TextFormat::GOLD . "Rank: " . TextFormat::WHITE . $rank);
        $form->addLabel(TextFormat::GOLD . "Level: " . TextFormat::WHITE . $level);
        $form->addLabel(TextFormat::GOLD . "Points: " . TextFormat::WHITE . $points . "§7/§f" . $npoints);
        $form->addLabel(TextFormat::GOLD . "Elo: " . TextFormat::WHITE . $elo);
        $form->addLabel(TextFormat::GOLD . "Time Played: " . TextFormat::WHITE . $timeplayed);
        $form->addLabel(TextFormat::GOLD . "Kills: " . TextFormat::WHITE . $kills);
        $form->addLabel(TextFormat::GOLD . "Deaths: " . TextFormat::WHITE . $deaths);
        $form->addLabel(TextFormat::GOLD . "Streak: " . TextFormat::WHITE . $streak);
        $form->addLabel(TextFormat::GOLD . "KDR: " . TextFormat::WHITE . $kdr);
        $form->addLabel(TextFormat::YELLOW . "Weekly Points: " . TextFormat::WHITE . $wpoints);
        $form->addLabel(TextFormat::YELLOW . "Monthly Points: " . TextFormat::WHITE . $mpoints);
        $form->addLabel(TextFormat::GREEN . "Duels - ");
        $form->addLabel(TextFormat::GOLD . "Played - " . TextFormat::WHITE . $duelplayed);
        $form->addLabel(TextFormat::GOLD . "Won - " . TextFormat::WHITE . $duelwon);
        $form->addLabel(TextFormat::GOLD . "Win Rate - " . TextFormat::WHITE . $this->getWinRate($duelwon, $duelplayed) . "%%");
        if ($online) {
            $form->addLabel(TextFormat::GOLD . "Status: " . TextFormat::WHITE . "Online");
        } else {
            $form->addLabel(TextFormat::GOLD . "Status: " . TextFormat::WHITE . "Offline");
            $form->addLabel(TextFormat::GOLD . "Last seen: " . TextFormat::WHITE . "$date at $time");
        }
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     */
    public function sendProfileInput(Player $player): void
    {
        $form = new CustomForm(null);
        $form->setTitle("§e§lProfile Menu");
        $form->addInput("Enter a player's name to view their profile -");
        $form->setCallable(function (Player $player, ?array $data): void {
            if ($data !== null) {
                $name = (string)$data[0];
                if ($this->pl->getUserManager()->getUser($name) === null) {
                    $result = "Player not found! Enter the name properly";
                    $this->sendResultForm($player, $result, "sendProfileMenu");
                    return;
                }
                $this->sendProfileView($player, $name);
            }
        });
        $player->sendForm($form);
    }

    /**
     * @param Player $player
     */
    public function sendServersMenu(Player $player): void
    {
        $buttons = [
            "§l§bFallenTech §3Hub",
            "§l§bFallenTech §cFactions",
            "§l§bFallenTech §eSkyblock-§cRed"
        ];
        $types = ["hub", "factions", "sb_red"];
        $func = function (Player $player, ?int $data) use ($types): void {
            if ($data !== null && isset($types[$data])) {
                if ($data !== 0) {
                    $this->pl->transfer($player, $types[$data]);
                } else {
                    $this->pl->transferToLobby($player);
                }
            }
        };
        $this->sendSimpleForm($player, "§bOur Servers", "§6Select a Server to transfer to -", $buttons, $func);
    }

    /**
     * @param Player $player
     */
    public function sendCEKitMenu(Player $player): void{
        $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
        $buttons = [
            "§l§bSword",
            "§l§bHelmet",
            "§l§bChestplate",
            "§l§bLeggings",
            "§l§bBoots"
        ];
        $func = function (Player $player, ?int $data) use ($user): void {
            if($data !== null){
                if($data == 0){
                    $this->sendCESwordMenu($player);
                }elseif ($data == 1){
                    $this->sendCEArmorMenu($player,$user->getPref()->helmet_ces,"Helmet");
                }elseif ($data == 2){
                    $this->sendCEArmorMenu($player,$user->getPref()->chestplate_ces,"Chestplate");
                }elseif ($data == 3){
                    $this->sendCEArmorMenu($player,$user->getPref()->leggings_ces,"Leggings");
                }elseif ($data == 4){
                    $this->sendCEArmorMenu($player,$user->getPref()->boots_ces,"Boots");
                }
            }
        };
        $this->sendSimpleForm($player, "§l§4CEPvP Kit", "§eSelect Item:", $buttons, $func);
    }

    /**
     * @param Player $player
     */
    private function sendCESwordMenu(Player $player): void{
        $enchantNames = [];
        $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
        $prefEnchants = $this->pl->getManager()->decryptPrefCES($user->getpref()->sword_ces);
        $selected = "";
        foreach($this->pl->getEnchantments() as $id => $data){
            if($data[4] == "Sword"){
                $extra = "";
                if(in_array($id, $prefEnchants)){
                    $extra = " §l§2[Equiped]";
                    $selected=$selected." §l".$this->pl->getManager()->getColorForEnchant($data[3]).$data[0];
                }
                $enchantNames[$id] = "§l".$this->pl->getManager()->getColorForEnchant($data[3]).$data[0].$extra;
                $enchantNames[$id] = $enchantNames[$id]."\n§r§8➼".$data[5];
            }
        }
        $func = function (Player $player, ?int $data) : void {
            if($data !== null){
                $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
                $prefEnchants = $this->pl->getManager()->decryptPrefCES($user->getpref()->sword_ces);
                $enchantIds = [];
                foreach($this->pl->getEnchantments() as $id => $ench) {
                    if ($ench[4] == "Sword") {
                        $enchantIds[] = $id;
                    }
                }
                if($data == 0){
                    $this->sendCEKitMenu($player);
                    return;
                } elseif ($data == 1){
                    $user->getPref()->sword_ces = "";
                } elseif(isset($enchantIds[$data-2])) {
                    if(str_contains($user->getPref()->sword_ces, $this->pl->getManager()->encryptPrefCES([$enchantIds[$data - 2]]))){
                        $user->getPref()->sword_ces = str_replace($this->pl->getManager()->encryptPrefCES([$enchantIds[$data - 2]]),"",$user->getPref()->sword_ces);
                    }else if(strlen($user->getPref()->sword_ces) >= 6){
                        $user->getPref()->sword_ces = substr($user->getPref()->sword_ces,-5) . $this->pl->getManager()->encryptPrefCES([$enchantIds[$data - 2]]);
                    }else {
                        $user->getPref()->sword_ces = $user->getPref()->sword_ces . $this->pl->getManager()->encryptPrefCES([$enchantIds[$data - 2]]);
                    }
                }
                $this->sendCESwordMenu($player);
                $user->updateStats();
            }
        };
        $this->sendSimpleForm($player, "§l§4CEPvP Kit: §6Sword", "§aSelected: \n[".$selected." §r§a]", array_merge(["§4Back","§4Remove All"],$enchantNames), $func);
    }

	/**
	 * @param Player $player
	 * @param        $prefData
	 * @param String $armorType
	 */
    private function sendCEArmorMenu(Player $player, &$prefData, String $armorType): void{
        $enchantNames = [];
        $prefEnchants = $this->pl->getManager()->decryptPrefCES($prefData);
        $selected = "";
        foreach($this->pl->getEnchantments() as $id => $data){
            if($data[4] == "Armor" || $data[4] == $armorType){
                $extra = "";
                if(in_array($id, $prefEnchants)){
                    $extra = " §l§2[Equiped]";
                    $selected=$selected." §l".$this->pl->getManager()->getColorForEnchant($data[3]).$data[0];
                }
                $enchantNames[$id] = "§l".$this->pl->getManager()->getColorForEnchant($data[3]).$data[0].$extra;
                $enchantNames[$id] = $enchantNames[$id]."\n§r§8➼".$data[5];
            }
        }
        $func = function (Player $player, ?int $data) use (&$prefData, $armorType): void {
            if($data !== null){
                $enchantIds = [];
                foreach($this->pl->getEnchantments() as $id => $ench) {
                    if ($ench[4] == "Armor" || $ench[4] == $armorType) {
                        $enchantIds[] = $id;
                    }
                }
                if($data == 0){
                    $this->sendCEKitMenu($player);
                    return;
                } elseif ($data == 1){
                    $prefData = "";
                } elseif(isset($enchantIds[$data-2])) {
                    if(str_contains($prefData, $this->pl->getManager()->encryptPrefCES([$enchantIds[$data - 2]]))){
                        $prefData = str_replace($this->pl->getManager()->encryptPrefCES([$enchantIds[$data - 2]]),"",$prefData);
                    }
                    else if(strlen($prefData) == 6){
                        $prefData = substr($prefData,-5) . $this->pl->getManager()->encryptPrefCES([$enchantIds[$data - 2]]);
                    }else {
                        $prefData = $prefData . $this->pl->getManager()->encryptPrefCES([$enchantIds[$data - 2]]);
                    }
                }
                $this->sendCEArmorMenu($player,$prefData,$armorType);
                $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
                $user->updateStats();
            }
        };
        $this->sendSimpleForm($player, "§l§4CEPvP Kit: §6".$armorType, "§aSelected: \n[".$selected." §r§a]", array_merge(["§4Back","§4Remove All"],$enchantNames), $func);
    }


}