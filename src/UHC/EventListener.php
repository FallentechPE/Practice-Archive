<?php


namespace UHC;

use JsonException;
use PermsX\event\RankChangeEvent;
use pocketmine\block\BlockLegacyIds;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\entity\Human;
use pocketmine\entity\Living;
use pocketmine\entity\projectile\EnderPearl;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityEffectAddEvent;
use pocketmine\event\entity\EntityEffectRemoveEvent;
use pocketmine\event\entity\EntityExplodeEvent;
use pocketmine\event\entity\EntityMotionEvent;
use pocketmine\event\entity\EntityRegainHealthEvent;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\entity\ProjectileHitBlockEvent;
use pocketmine\event\entity\ProjectileLaunchEvent;
use pocketmine\event\inventory\CraftItemEvent;
use pocketmine\event\inventory\InventoryTransactionEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerChatEvent;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\event\player\PlayerDropItemEvent;
use pocketmine\event\player\PlayerExhaustEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemConsumeEvent;
use pocketmine\event\player\PlayerItemHeldEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerJumpEvent;
use pocketmine\event\player\PlayerLoginEvent;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\event\player\PlayerPreLoginEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerRespawnEvent;
use pocketmine\item\Arrow;
use pocketmine\item\GoldenApple;
use pocketmine\item\ItemIds;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\utils\TextFormat;
use pocketmine\world\Position;
use pocketmine\world\World;
use UHC\duel\DuelArenaManager;
use UHC\enchants\armor\Antidote;
use UHC\enchants\armor\BaseArmorEnchant;
use UHC\enchants\armor\Inspirit;
use UHC\enchants\armor\Sharingan;
use UHC\enchants\BaseEnchantment;
use UHC\enchants\sword\BaseMeleeEnchant;
use UHC\item\SPotion;
use UHC\user\UserManager;

class EventListener implements Listener
{

    /** @var Main */
    private Main $plugin, $pl;
    /** @var UserManager */
    private UserManager $um;
    /** @var Manager */
    private Manager $man;
    /** @var EvFunctions */
    private EvFunctions $ev;
    /** @var DuelArenaManager|null */
    private ?DuelArenaManager $dam;

    /**
     * EventListener constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
        $this->pl = $plugin;
        $this->um = $plugin->getUserManager();
        $this->man = $plugin->getManager();
        $this->ev = $plugin->getEvFunctions();
        $this->dam = $this->man->getDuelArenaManager();
        $this->pl->getServer()->getPluginManager()->registerEvents($this, $plugin);
    }

    /**
     * @param PlayerChatEvent $ev
     */
    public function onChat(PlayerChatEvent $ev): void
    {
        if ($ev->isCancelled()) return;

        $player = $ev->getPlayer();
        $name = $player->getName();

        if (isset($this->pl->players[$name]) && ($this->pl->players[$name]["time"] >= time()) && !$this->pl->staffapi->isSoftStaff($name) && !in_array($this->pl->staffapi->getStaffRank($name), ["Builder", "Head-Builder"], true)) {
            $this->pl->players[$name]["time"] = time() + 2;
            ++$this->pl->players[$name]["warnings"];
            $ev->cancel();
            if ($this->pl->players[$name]["warnings"] === 3)
                $player->sendMessage(TextFormat::RED . "CAREFUL... LAST WARNING!");
            elseif ($this->pl->players[$name]["warnings"] > 3)
                $player->kick(TextFormat::RED . "DONT SPAM FALLENTECH!", false);
            else
                $player->sendMessage(TextFormat::RED . "Please be polite, do not chat too fast!");
            return;
        } else
            $this->pl->players[$name] = array("time" => time() + 2, "warnings" => 0);

        $message = TextFormat::clean($ev->getMessage());
        if (str_replace(' ', '', $message) === "") {
            $ev->cancel();
            return;
        }
        if (!$this->pl->hasOp($player)) {
            if (strlen(preg_replace('![^A-Z]+!', '', $message)) > 6) $message = strtolower($message); // capslimit
        }
        $ev->setFormat($this->ev->getNormalChatFormat($player) . ucfirst($message));
    }

    /**
     * @param RankChangeEvent $event
     */
    public function onRankChange(RankChangeEvent $event): void
    {
        $player = $event->getPlayer();
        if ($player instanceof Player) {
            $this->ev->setNametag($player);
        }
    }

    /**
     * @param PlayerPreLoginEvent $ev
     */
    public function onPreLogin(PlayerPreLoginEvent $ev): void
    {
        $player = $ev->getPlayerInfo();
        if (count($this->pl->getServer()->getOnlinePlayers()) >= Main::MAX_PLAYERS and !$this->ev->hasPremiumRank($player->getUsername())) {
            $ev->setKickReason(PlayerPreLoginEvent::KICK_REASON_SERVER_FULL, "§6Server is full for beta test for now\nMax count is " . Main::MAX_PLAYERS . "!\n§eTry again later, Server isn't fully released yet!");
        }
    }

    /**
     * @param PlayerLoginEvent $event
     */
    public function onLogin(PlayerLoginEvent $event): void
    {
        $player = $event->getPlayer();
        $name = $player->getName();
        $extraData = $player->getNetworkSession()->getPlayerInfo()->getExtraData();

        $this->plugin->os[$name] = (int)$extraData["DeviceOS"];
        #$this->plugin->model[$player->getName()] = (string)$extraData["DeviceModel"];
    }

    /**
     * @param PlayerMoveEvent $e
     */
    public function onMove(PlayerMoveEvent $e): void
    {
        if (isset($this->pl->autosprint[$e->getPlayer()->getName()])) {
            if ($e->getTo()->getFloorX() !== $e->getFrom()->getFloorX() || $e->getTo()->getFloorZ() !== $e->getFrom()->getFloorZ()) {
                $e->getPlayer()->setSprinting();
            }
        }
    }

    /**
     * @param PlayerJoinEvent $event
     */
    public function onJoin(PlayerJoinEvent $event): void
    {
        $player = $event->getPlayer();
        $this->plugin->teleportToSpawn($player);
        $event->setJoinMessage("");
        foreach ($this->pl->msgs['joinmessages'] as $message) $player->sendMessage($message);
        foreach ($this->pl->hidden as $players) $players->hidePlayer($player);
        $this->man->resetPlayer($player); // clear inv and gamemode
        $this->man->setHubItems($player); // default items
        $this->um->setUserOnline($player); // database
        $user = $this->um->getOnlineUser($player->getName());
        $player->getEffects()->clear();
        if ($user->getPref()->capes_enabled) $this->ev->checkCape($player);
        if ($user->getPref()->night_mode) {
            $player->getEffects()->remove(VanillaEffects::NIGHT_VISION());
        } else {
            if (!$player->getEffects()->has(VanillaEffects::NIGHT_VISION())) {
                $player->getEffects()->add(new EffectInstance(VanillaEffects::NIGHT_VISION(), 200 * 60 * 20, 3, false));
            }
        }
        if (!$this->pl->staffapi->isSoftStaff($player->getName())) {
            $msg = "➼§7[§a+§7] §a{$player->getName()} §ejoined the game!";
            if ($user->getPref()->welcome_msg) {
                Server::getInstance()->broadcastMessage($msg);
            } else {
                $this->ev->sendStaffMessage($msg);
            }
        }
        $this->plugin->getParticleManager()->sendParticle($player, $player->getWorld()->getDisplayName());
        //$player->sendTitle("§l§c1.13 Update Warning", "§bDo not Update!\n§6You won't be able to \n§6join §bFallenTech §6if you update to 1.13\n§cTurn off auto update rn!", 40, 40, 40);
        $this->ev->setNametag($player);
    }

    /**
     * @param Player $player
     * @param string $message
     */
    public function sendMessage(Player $player, string $message = ''): void
    {
        $player->sendMessage(Main::PREFIX . $message);
    }


    /**
     * @param CraftItemEvent $event
     */
    public function onCraft(CraftItemEvent $event): void
    {
        $player = $event->getTransaction()->getSource();
        if (!$this->man->isAnArena($player->getWorld()->getDisplayName())) {
            if (!$this->pl->hasOp($player)) $event->cancel();
        } else {
            if ($player->isSneaking()) $player->sendMessage("§cDont crouch and craft, its buggy.");
        }
    }

    /**
     * @param InventoryTransactionEvent $event
     */
    public function onTransaction(InventoryTransactionEvent $event): void
    {
        $player = $event->getTransaction()->getSource();
        if (!$this->man->isAnArena($player->getWorld()->getDisplayName())) {
            if (!isset($this->plugin->gandalf->edit[$player->getName()]) && !$this->pl->hasOp($player)) $event->cancel();
        }
    }

    /**
     * @param EntityRegainHealthEvent $event
     */
    public function onEntityRegainHealth(EntityRegainHealthEvent $event): void
    {
        //This code is literally just a workaround for the gandalf device issue, change back after
        $player = $event->getEntity();
        if($player instanceof Player && ($user = $this->pl->getUserManager()->getOnlineUser($player->getName())) !== null) {
//            $this->pl->getPlayerOS($player->getName());
            $name = "§7[{$user->getLevel()}]{$this->pl->staffapi->getSetRankColor($player->getName())} §a{$player->getName()}§r\n§7[§c" . (int)$player->getHealth() . "§7]" . TextFormat::BOLD . TextFormat::AQUA;
            $player->setNameTag($name);
        }
    }

    /**
     * @param EntityDamageEvent $event
     * @priority MONITOR
     */
    public function kbFix(EntityDamageEvent $event): void
    {
        if ($event->isCancelled()) return;
        if (!$event instanceof EntityDamageByEntityEvent) return;
        $player = $event->getEntity();
        if ($player instanceof Player && $event->getDamager() instanceof Player) {
            $event->setKnockBack(0.392);
        }
    }

    /**
     * @param EntityDamageEvent $event
     */
    public function onHit(EntityDamageEvent $event): void
    {
        $player = $event->getEntity();
        if ($player instanceof Player) {
            if ($player->noDamageTicks <= 0)
                $this->ev->renderNameTag($player);
            if (isset($this->pl->god[$player->getName()])) {
                $event->cancel();
                return;
            }
            if ($this->ev->isInsideSpawn($player->getPosition())) {
                $event->cancel();
                return;
            }
            if (!$this->man->isAnArena($player->getWorld()->getDisplayName())) { // hub and waiting
                $event->cancel();
                if ($event->getCause() === EntityDamageEvent::CAUSE_FIRE_TICK) $player->extinguish();
                if ($event->getCause() === EntityDamageEvent::CAUSE_VOID) {
                    $player->teleport($player->getWorld()->getSpawnLocation());
                }
            } elseif ($player->getWorld()->getDisplayName() === Main::POTPVP_WORLD || $player->getWorld()->getDisplayName() === Main::CEPVP_WORLD) {
                if (isset($this->pl->potpvp[$player->getName()]) or isset($this->pl->cepvp[$player->getName()])) {
                    if ($event->isCancelled()) return;
                    if ($event instanceof EntityDamageByEntityEvent) {
                        $damager = $event->getDamager();
                        if ($damager instanceof Player) {
                            if ($player->getPosition()->getFloorY() > Main::POTPVP_PVP_Y) $event->cancel();
                            else {
                                $this->pl->combatlog[$player->getName()] = time();
                                $this->pl->combatlog[$damager->getName()] = time();
                                $user = $this->um->getOnlineUser($player->getName());
                                $user2 = $this->um->getOnlineUser($damager->getName());
                                $user->setLastAttacker($damager->getName());
                                $user2->setLastAttacker($player->getName());
                                if (isset($this->pl->cepvp[$player->getName()])) {
                                    $heldItem = $damager->getInventory()->getItemInHand();
                                    if ($heldItem->hasEnchantments()) {
                                        foreach ($heldItem->getEnchantments() as $ench) {
                                            $type = $ench->getType();
                                            if ($type instanceof BaseMeleeEnchant && $type->isApplicableTo($player)) {
                                                $type->onActivation($damager, $player, $event, $ench->getLevel());
                                            }
                                        }
                                    }
                                    foreach ($player->getArmorInventory()->getContents() as $item) {
                                        if ($item->hasEnchantments()) {
                                            foreach ($item->getEnchantments() as $ench) {
                                                $type = $ench->getType();
                                                if ($type instanceof BaseArmorEnchant && $type->isApplicableTo($player)) {
                                                    $type->onActivation($damager, $player, $ench->getLevel());
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    } else {
                        if ($event->getCause() == EntityDamageEvent::CAUSE_PROJECTILE || $event->getCause() == EntityDamageEvent::CAUSE_FALL) $event->cancel();
                        if ($event->getCause() == EntityDamageEvent::CAUSE_SUFFOCATION) {
                            if ($this->pl->isInCombat($player) !== false) {
                                $player->kill();
                                unset($this->pl->combatlog[$player->getName()]);
                            } else {
                                if (!$this->pl->staffapi->isSoftStaff($player->getName())) {
                                    if ($player->getPosition()->distance($player->getWorld()->getSpawnLocation()) > 6) {
                                        $this->pl->teleportToSpawn($player);
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * @param PlayerExhaustEvent $event
     */
    public function onExhaust(PlayerExhaustEvent $event): void
    {
        $event->cancel();
    }

    /**
     * @param EntityTeleportEvent $event
     */
    public function onTeleport(EntityTeleportEvent $event): void
    {
        $player = $event->getEntity();
        if ($player instanceof Player) {
            $from = $event->getFrom();
            $to = $event->getTo();
            $level = $player->getWorld();
            $this->plugin->getParticleManager()->sendParticle($player, $to->getWorld()->getDisplayName());
            if ($from->getWorld()->getDisplayName() !== $to->getWorld()->getDisplayName()) { // level change
                if ($to->getWorld()->getDisplayName() === Main::DEFAULT_WORLD) {
                    $this->man->resetPlayer($player);
                    $this->man->setHubItems($player);
                    $this->man->leaveQueues($player);
                    $this->sendMessage($player, "§cSending you back to §elobby...");
                    unset($this->pl->potpvp[$player->getName()]);
                    unset($this->pl->cepvp[$player->getName()]);
                    $player->setScale(1);
                } else {
                    if (isset($this->pl->hidden[$player->getName()])) {
                        unset($this->pl->hidden[$player->getName()]);
                        foreach ($this->pl->getServer()->getOnlinePlayers() as $players) {
                            $player->showPlayer($players);
                        }
                    }
                }
            }
            if (!isset($this->pl->epearls[$player->getName()])) return;
            if ($this->isBlockGlitching($to, $level)) {
                $to = $from;
                $player->sendMessage("§cTeleportation cancelled due to suffocation!");
            }
            $vec = $to->floor();
            $event->setTo(new Position($vec->getFloorX(), $vec->getFloorY(), $vec->getFloorZ(), $to->getWorld()));
        }
    }

    /**
     * @param Position $to
     * @param World $level
     * @return bool
     */
    public function isBlockGlitching(Position $to, World $level): bool
    {
        $pos = new Vector3($to->getFloorX(), $to->getFloorY(), $to->getFloorZ());
        $bid = $level->getBlock($pos)->getId();
        $pos2 = new Vector3($to->getFloorX(), $to->getFloorY() + 1, $to->getFloorZ());
        $bid2 = $level->getBlock($pos2)->getId();
        // write suffocation blocks below
        $blocks = [BlockLegacyIds::STONE_BRICK_STAIRS, BlockLegacyIds::STONE_BRICK, BlockLegacyIds::LADDER, BlockLegacyIds::STONE_SLAB, BlockLegacyIds::TERRACOTTA, BlockLegacyIds::GREEN_GLAZED_TERRACOTTA, BlockLegacyIds::GRASS_PATH, BlockLegacyIds::DIRT, BlockLegacyIds::COBBLESTONE, BlockLegacyIds::BEDROCK, BlockLegacyIds::INVISIBLE_BEDROCK, BlockLegacyIds::GLASS, BlockLegacyIds::GRASS, BlockLegacyIds::WOOD, BlockLegacyIds::WOOL, BlockLegacyIds::STAINED_GLASS, BlockLegacyIds::DARK_OAK_STAIRS];
        if (in_array($bid, $blocks, true) && in_array($bid2, $blocks, true)) return true;
        return false;
    }

    /**
     * @param PlayerJumpEvent $event
     */
    public function onJump(PlayerJumpEvent $event): void
    {
        $player = $event->getPlayer();
        if (!isset($this->pl->potpvp[$player->getName()])) return;
        $player->getHungerManager()->exhaust(0.2, PlayerExhaustEvent::CAUSE_JUMPING);
    }

    /**
     * @param EntityRegainHealthEvent $ev
     */
    public function onRegen(EntityRegainHealthEvent $ev): void
    {
        $player = $ev->getEntity();
        if ($player instanceof Player) {
            if (!isset($this->pl->potpvp[$player->getName()])) return;
            if ($ev->getRegainReason() == EntityRegainHealthEvent::CAUSE_SATURATION) {
                $ev->cancel();
            }
        }
    }

    /**
     * @param EntityEffectRemoveEvent $event
     */
    public function onEffectRemove(EntityEffectRemoveEvent $event): void
    {
        if ($event->getEffect()->getType() === VanillaEffects::NIGHT_VISION() and !$event->getEffect()->hasExpired()) {
            $entity = $event->getEntity();
            if (!$entity instanceof Player) return;
            if (isset($this->pl->turnOffNight[$entity->getName()])) {
                unset($this->pl->turnOffNight[$entity->getName()]);
            } else {
                $event->cancel();
            }
        }
    }

    public function onEffectAdd(EntityEffectAddEvent $event): void
    {
        $effect = $event->getEffect();
        $entity = $event->getEntity();
        if ($entity instanceof Player) {
            if ($effect->getType() === VanillaEffects::POISON() and BaseEnchantment::hasEnchantment($entity->getArmorInventory()->getChestplate(), Antidote::$id)) { // antidote
                $event->cancel();
            } elseif ($effect->getType() === VanillaEffects::BLINDNESS() and BaseEnchantment::hasEnchantment($entity->getArmorInventory()->getHelmet(), Sharingan::$id)) { // sharingan
                $event->cancel();
            } elseif ($effect->getType() === VanillaEffects::NAUSEA() and BaseEnchantment::hasEnchantment($entity->getArmorInventory()->getHelmet(), Inspirit::$id)) { // inspirit
                $event->cancel();
            }
        }
    }

    /**
     * @param PlayerDropItemEvent $event
     */
    public function onItemDrop(PlayerDropItemEvent $event): void
    {
        $player = $event->getPlayer();
        if (!isset($this->plugin->gandalf->edit[$player->getName()]) && !$this->pl->hasOp($player)) $event->cancel();
    }

    /**
     * @param PlayerDeathEvent $event
     */
    public function onPlayerDeath(PlayerDeathEvent $event): void
    {
        $player = $event->getPlayer();
        $event->setDeathMessage("");
        if (!(isset($this->pl->potpvp[$player->getName()]) || isset($this->pl->cepvp[$player->getName()]))) {
            if ($this->man->isAnArena($player->getWorld()->getDisplayName())){
                return;
            }
        }
        $event->setDrops([]);
        $event->setXpDropAmount(0);
        $cause = $player->getLastDamageCause();
        if ($cause === null) return;
        if ($cause instanceof EntityDamageByEntityEvent) {
            $killer = $cause->getDamager();
            if ($killer instanceof Player and $this->pl->isInCombat($player) !== false) {
                $this->ev->killReward($killer, $player);
                if(isset($this->pl->cepvp[$killer->getName()])){
                    $this->pl->getManager()->setCeKit($killer);
                }
            }
        } else {
            $causes = [EntityDamageEvent::CAUSE_SUFFOCATION, EntityDamageEvent::CAUSE_VOID, EntityDamageEvent::CAUSE_DROWNING, EntityDamageEvent::CAUSE_FALL, EntityDamageEvent::CAUSE_FIRE, EntityDamageEvent::CAUSE_FIRE_TICK, EntityDamageEvent::CAUSE_LAVA, EntityDamageEvent::CAUSE_STARVATION, EntityDamageEvent::CAUSE_BLOCK_EXPLOSION, EntityDamageEvent::CAUSE_ENTITY_EXPLOSION];
            if (in_array($cause->getCause(), $causes, true)) {
                if (($user = $this->um->getOnlineUser($player->getName())) === null) return;
                if (($la = $user->getLastAttacker()) instanceof Player and $this->pl->isInCombat($player) !== false) {
                    $user->setLastAttacker(null);
                    if ($la->isOnline() && $la->getName() !== $player->getName()) {
                        $this->ev->killReward($la, $player);
                        if(isset($this->pl->cepvp[$la->getName()])){
                            $this->pl->getManager()->setCeKit($la);
                        }
                    }
                }
            }
        }
        unset($this->pl->combatlog[$player->getName()]);
    }

    /**
     * @param PlayerQuitEvent $event
     */
    public function onQuit(PlayerQuitEvent $event): void
    {
        $player = $event->getPlayer();
        $event->setQuitMessage("");
        if (!$this->pl->staffapi->isSoftStaff($player->getName())) {
            $event->setQuitMessage("➼§7[§c-§7] §a{$player->getName()} §cleft the game!");
        }
        if (!$this->pl->hasOp($player)) $this->man->clearInv($player);
        if (!$this->plugin->gandalf->restarting && !$this->pl->restarting) {
            if (isset($this->pl->potpvp[$player->getName()]) || isset($this->pl->cepvp[$player->getName()])) {
                if ($this->pl->isInCombat($player) !== false) {
                    if (($user = $this->um->getOnlineUser($player->getName())) === null) return;
                    if (($la = $user->getLastAttacker()) !== null) $this->ev->killReward($la, $player);
                    $player->save();
                    unset($this->pl->combatlog[$player->getName()]);
                }
            }
            if ($this->man->isInQueue($player)) $this->man->leaveQueues($player);
            unset($this->pl->windows[$player->getName()]);
            unset($this->pl->potpvp[$player->getName()]);
            unset($this->pl->cepvp[$player->getName()]);
            unset($this->pl->hidden[$player->getName()]);
        }
        $player->getEffects()->remove(VanillaEffects::NIGHT_VISION());
        $this->um->setUserOffline($player);
    }

    /**
     * @param PlayerRespawnEvent $event
     */
    public function onRespawn(PlayerRespawnEvent $event): void
    {
        $player = $event->getPlayer();
        unset($this->pl->potpvp[$player->getName()]);
        $event->setRespawnPosition($this->pl->getServer()->getWorldManager()->getDefaultWorld()->getSpawnLocation());
        $user = $this->um->getOnlineUser($player->getName());
        if (!$user->getPref()->night_mode) {
            $player->getEffects()->add(new EffectInstance(VanillaEffects::NIGHT_VISION(), 200 * 60 * 20, 3, false));
        }
    }

    /**
     * @param PlayerItemConsumeEvent $event
     */
    public function onConsume(PlayerItemConsumeEvent $event): void
    {
        $player = $event->getPlayer();
        $item = $event->getItem();
        if ($item instanceof GoldenApple) {
            if (isset($this->pl->gapple[$player->getName()])) {
                $time = $this->pl->gapple[$player->getName()];
                $max = 8;
                if (($left = time() - $time) < $max) {
                    $event->cancel();
                    $this->sendMessage($player, "§cYou need to wait §a" . ($max - $left) . " §cseconds to eat an apple again!");
                    return;
                }
            }
            $this->pl->gapple[$player->getName()] = time();
        }
    }

    /**
     * @param ProjectileHitBlockEvent $event
     */
    public function onHitBlock(ProjectileHitBlockEvent $event): void
    { // arrow despawn if hits a block
        $entity = $event->getEntity();
        if ($entity instanceof Arrow) $event->getEntity()->flagForDespawn();
        if ($entity instanceof EnderPearl) {
            $player = $entity->getOwningEntity();
            if ($player instanceof Player) {
                $ray = $event->getRayTraceResult();
                if ($ray->hitFace != Facing::UP) {
                    $player->sendMessage("§cTeleportation cancelled due to suffocation");
                    $entity->setOwningEntity(null);
                }
            }
        }
    }

    /**
     * @param PlayerItemHeldEvent $event
     */
    public function onItemHeld(PlayerItemHeldEvent $event): void
    {
        $player = $event->getPlayer();
        $item = $event->getItem();
        switch ($item->getId()) {
            case 386:
            case 387:
            case 122:
            case 138:
            case 513:
            case 384:
            case 383:
            case 130:
                $player->getInventory()->remove($item);
                $this->sendMessage($player, "§6§lThat item is banned.");
                break;
        }
        if($item->getId() == ItemIds::DIAMOND_SWORD){
            $player->sendPopup(substr($item->getCustomName(),0, strpos($item->getCustomName(),"\n")));
        }
    }

    /**
     * @param ProjectileLaunchEvent $event
     */
    public function onLaunch(ProjectileLaunchEvent $event): void
    {
        $entity = $event->getEntity();
        if ($entity instanceof EnderPearl) {
            $player = $entity->getOwningEntity();
            if ($player instanceof Player) {
                $this->pl->epearls[$player->getName()] = time() + Main::EPEARL_COOLDOWN;
            }
        }
    }

    /**
     * @param PlayerItemUseEvent $event
     * @return void
     */
    public function onItemUse(PlayerItemUseEvent $event): void
    {
        $player = $event->getPlayer();
        $item = $event->getItem();
        if ($item->getId() === ItemIds::ENDER_PEARL) {
            if (isset($this->pl->epearls[$player->getName()])) {
                $time = $this->pl->epearls[$player->getName()];
                if ($time > time()) {
                    $event->cancel();
                    if (!isset($this->pl->using[$player->getName()]) || $this->pl->using[$player->getName()] <= time()) {
                        $this->pl->using[$player->getName()] = time() + 1;
                        $left = $time - time();
                        $this->sendMessage($player, "§cPlease wait §4" . $left . " §csecs to Pearl again!");
                    }
                }
            }
        }
    }

    /**
     * @param PlayerInteractEvent $event
     */
    public function onPlayerInteract(PlayerInteractEvent $event): void
    {
        $player = $event->getPlayer();
        $block = $event->getBlock();
        $item = $player->getInventory()->getItemInHand();
        if($item instanceof SPotion){
            $player->useHeldItem();
        }
        $canedit = isset($this->pl->gandalf->edit[$player->getName()]);
        if (!$canedit && ($block->getId() == ItemIds::ITEM_FRAME_BLOCK || $block->getId() == BlockLegacyIds::TRAPDOOR) && ($player->getWorld()->getDisplayName() == Main::DEFAULT_WORLD)) {
            $event->cancel();
            return;
        }
        if ($this->man->isInQueue($player)) {
            if ($item->getId() == $this->pl->items['leave']['id'] && $item->getCustomName() == $this->pl->items['leave']['name']) {
                $event->cancel();
                $this->pl->teleportToSpawn($player);
                $this->sendMessage($player, "§cSuccessfully left Queue!");
                return;
            }
        }
        if (!$this->man->isAnArena($player->getWorld()->getDisplayName())) {
            if (!isset($this->pl->using[$player->getName()]) || $this->pl->using[$player->getName()] <= time()) {
                $this->pl->using[$player->getName()] = time() + 1;
                if ($item->getId() == $this->pl->items['hide']['id'] && $item->getCustomName() == $this->pl->items['hide']['name']) {
                    $event->cancel();
                    if (isset($this->pl->hidden[$player->getName()])) {
                        unset($this->pl->hidden[$player->getName()]);
                        foreach ($this->pl->getServer()->getOnlinePlayers() as $players) {
                            $player->showPlayer($players);
                        }
                        $player->sendMessage("§a> §ePlayers are now §avisible!");
                    } else {
                        $this->pl->hidden[$player->getName()] = $player;
                        foreach ($this->pl->getServer()->getOnlinePlayers() as $players) {
                            $player->hidePlayer($players);
                        }
                        $player->sendMessage("§a> §ePlayers are now §chidden!");
                    }
                    return;
                }
                if ($item->getId() == $this->pl->items['profile']['id'] && $item->getCustomName() == $this->pl->items['profile']['name']) {
                    $event->cancel();
                    $this->pl->getFormFunctions()->sendProfileMenu($player);
                    return;
                }
                if ($item->getId() == $this->pl->items['selector']['id'] && $item->getCustomName() == $this->pl->items['selector']['name']) {
                    $event->cancel();
                    $this->pl->getFormFunctions()->sendGameSelectorMenu($player);
                    return;
                }
                if ($item->getId() == $this->pl->items['arsp']['id'] && $item->getCustomName() == $this->pl->items['arsp']['name']) {
                    $event->cancel();
                    $this->pl->getFormFunctions()->sendSpectateGameMenu($player);
                    return;
                }
                if ($item->getId() == $this->pl->items['invite']['id'] && $item->getCustomName() == $this->pl->items['invite']['name']) {
                    $event->cancel();
                    $this->pl->getFormFunctions()->sendDuelInviteMenu($player);
                    return;
                }
                if ($item->getId() == $this->pl->items['titles']['id'] && $item->getCustomName() == $this->pl->items['titles']['name']) {
                    $event->cancel();
                    $this->pl->getFormFunctions()->sendTitleMenu($player);
                    return;
                }
            }
            if (!$canedit) $event->cancel();
        }
    }

    /**
     * @param BlockBreakEvent $event
     * @return void
     */
    public function onBreak(BlockBreakEvent $event): void
    {
        $player = $event->getPlayer();
        $block = $event->getBlock();
        $canedit = isset($this->pl->gandalf->edit[$player->getName()]);
        if (!$canedit) {
            $event->cancel();
            return;
        }
        if (isset($this->dam->setUp[$player->getName()])) {
            if (!isset($this->pl->using[$player->getName()]) || $this->pl->using[$player->getName()] <= time()) {
                $this->pl->using[$player->getName()] = time() + 1;
                $event->cancel();
                $data = $this->dam->setUp[$player->getName()];
                $type = substr($data, 0, 1);
                if ($type == 'p') {
                    $now = substr($data, 1);
                    $this->dam->arenaMap->set("Player" . $now, array("x" => $block->getPosition()->x, "y" => $block->getPosition()->y, "z" => $block->getPosition()->z));
                    $player->sendMessage(TextFormat::AQUA . "Player $now pos: §f{$block->getPosition()->x} {$block->getPosition()->y} {$block->getPosition()->z}");
                    $now = (int)$now;
                    if ($now != 2) {
                        $next = $now + 1;
                        $player->sendMessage(TextFormat::GREEN . "Please break Player $next position now");
                        $this->dam->setUp[$player->getName()] = "p" . $next;
                    } else {
                        unset($this->dam->setUp[$player->getName()]);
                        try {
                            $this->dam->arenaMap->save();
                        } catch (JsonException) {
                        }
                        $player->sendMessage(TextFormat::GREEN . "Arena set up successfully! Restart to enable");
                    }
                }
            }
        }
    }

    /**
     * @param BlockPlaceEvent $event
     */
    public function onPlace(BlockPlaceEvent $event): void
    {
        $player = $event->getPlayer();
        $canedit = isset($this->pl->gandalf->edit[$player->getName()]);
        if (!$canedit) {
            $event->cancel();
        }
    }

    /**
     * @param EntityMotionEvent $ev
     */
    public function onEntityMotion(EntityMotionEvent $ev): void
    {
        $entity = $ev->getEntity();
        if ($entity instanceof Living && !$entity instanceof Human) {
            $ev->cancel();
        }
    }

    /**
     * @param EntityExplodeEvent $event
     */
    public function onTNTExplode(EntityExplodeEvent $event): void
    {
        $event->cancel();
    }

}