<?php


namespace UHC\duel;


use pocketmine\entity\effect\VanillaEffects;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityEffectAddEvent;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerChatEvent;
use pocketmine\event\player\PlayerDeathEvent;
use pocketmine\event\player\PlayerDropItemEvent;
use pocketmine\event\player\PlayerItemHeldEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerRespawnEvent;
use pocketmine\event\server\CommandEvent;
use pocketmine\item\Armor;
use pocketmine\item\TieredTool;
use pocketmine\player\Player;
use UHC\Main;
use UHC\Manager;

class DuelArenaEvents implements Listener
{

    /** @var Main */
    public Main $pl;
    /** @var ?DuelArena */
    public ?DuelArena $arena = null;
    /** @var ?Manager */
    public ?Manager $man = null;
    /** @var ?DuelArenaManager */
    public ?DuelArenaManager $dm = null;
    public array $blocks = [];

    /**
     * DuelArenaEvents constructor.
     * @param Main $plugin
     * @param DuelArena $arena
     */
    public function __construct(Main $plugin, DuelArena $arena)
    {
        $this->pl = $plugin;
        $this->arena = $arena;
        $this->man = $plugin->getManager();
        $this->dm = $this->man->getDuelArenaManager();
        $plugin->getServer()->getPluginManager()->registerEvents($this, $plugin);
    }

    /**
     * @param PlayerRespawnEvent $event
     */
    public function onRespawn(PlayerRespawnEvent $event): void
    {
        $player = $event->getPlayer();
        $this->man->resetPlayer($player);
        $this->man->setHubItems($player);
    }

    /**
     * @param EntityDamageEvent $event
     */
    public function onHit(EntityDamageEvent $event): void
    {
        $p2 = $event->getEntity();
        if ($p2->isClosed()) return; // slapper
        if ($this->arena->worldName != $p2->getWorld()->getDisplayName()) return;
        if ($p2 instanceof Player) {
            if ($event instanceof EntityDamageByEntityEvent) {
                $p1 = $event->getDamager();
                if ($p1 instanceof Player) {
                    if (isset($this->arena->players[$p1->getName()]) && isset($this->arena->players[$p2->getName()])) {
                        if (!$this->arena->pvpStatus) {
                            $event->cancel();
                        } else {
                            $event->setKnockBack(0.382);
                            if ($this->arena->type == 'combo') {
                                if (!$p1->getInventory()->getItemInHand() instanceof TieredTool && !$p1->getInventory()->getItemInHand() instanceof Armor) {
                                    $event->setModifier($event->getBaseDamage() * 2, 100);
                                }
                            }
                            if ($event->getFinalDamage() >= $p2->getHealth()) {
                                $event->cancel();
                                $this->arena->playerDeath($p2);
                            }
                        }
                    }
                }
            } else {
                if ($event->getCause() === EntityDamageEvent::CAUSE_FALL || $event->getCause() === EntityDamageEvent::CAUSE_SUFFOCATION) {
                    $event->cancel();
                } elseif ($event->getCause() === EntityDamageEvent::CAUSE_VOID) {
                    if (isset($this->arena->players[$p2->getName()])) {
                        $event->cancel();
                        $this->arena->playerDeath($p2);
                    }
                } else {
                    if (isset($this->arena->players[$p2->getName()])) {
                        if ($p2->getHealth() <= $event->getFinalDamage()) {
                            $event->cancel();
                            $this->arena->playerDeath($p2);
                            foreach ($this->arena->allPlayers as $p) {
                                $this->sendMessage($p, "§l§6➼§d[Death]§r§a> §a{$p2->getName()} §cdied.");
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * @param Player $player
     * @param string $message
     */
    public function sendMessage(Player $player, string $message = ""): void
    {
        $player->sendMessage(Main::DUEL_PREFIX . $message);
    }

    /**
     * @param PlayerDeathEvent $event
     */
    public function onDeath(PlayerDeathEvent $event): void
    {
        $dead = $event->getPlayer();
        if ($dead->getWorld()->getDisplayName() != $this->arena->worldName) return;
        $cause = $dead->getLastDamageCause();
        if ($cause instanceof EntityDamageByEntityEvent) {
            $killer = $cause->getDamager();
            if ($killer instanceof Player) {
                $event->setDrops([]); // for potpvp too
                if (isset($this->arena->players[$dead->getName()])) {
                    $this->arena->playerDeath($dead);
                }
            }
        }
        if (isset($this->arena->players[$dead->getName()])) {
            $this->arena->playerDeath($dead);
        }
    }

    /**
     * @param EntityTeleportEvent $event
     */
    public function onTeleportBackToHub(EntityTeleportEvent $event): void
    {
        $player = $event->getEntity();
        if (!$player instanceof Player) return;
        $player->getEffects()->clear();
        if (!isset($this->arena->allPlayers[$player->getName()])) return;

        $from = $event->getFrom();
        $to = $event->getTo();
        if ($from->getWorld()->getDisplayName() === $to->getWorld()->getDisplayName()) return;

        if ($to->getWorld()->getDisplayName() !== $this->arena->worldName) {
            unset($this->arena->allPlayers[$player->getName()]);
            if (isset($this->arena->inGamePlayers[$player->getName()])) unset($this->arena->inGamePlayers[$player->getName()]);
            if (isset($this->arena->spectators[$player->getName()])) unset($this->arena->spectators[$player->getName()]);
            $this->man->resetPlayer($player);
            $this->man->setHubItems($player);
            $this->pl->teleportToSpawn($player);
            if (isset($this->arena->players[$player->getName()])) {
                if (!$this->arena->over) {
                    $this->arena->checkRemaining($player);
                }
            }
        }
    }

    /**
     * @param PlayerChatEvent $ev
     */
    public function onChat(PlayerChatEvent $ev): void
    {
        $player = $ev->getPlayer();
        if ($this->arena->worldName != $player->getWorld()->getDisplayName()) return;
        if ($this->pl->staffapi->isSoftStaff($player->getName())) return;
        if (isset($this->arena->spectators[$player->getName()])) {
            $ev->cancel();
            $this->sendMessage($player, "§cNo chatting with players playing.");
        }
    }

    /**
     * @param CommandEvent $event
     */
    public function onCmd(CommandEvent $event): void
    {
        $player = $event->getSender();
        if (!$player instanceof Player) return;

        if ($this->arena->worldName !== $player->getWorld()->getDisplayName()) return;
        if ($this->pl->staffapi->isSoftStaff($player->getName())) return;
        if (isset($this->arena->spectators[$player->getName()])) {
            $event->cancel();
            $this->sendMessage($player, "§cNo commands while spectating, use the wool in your inventory to leave the arena.");
        }
    }

    /**
     * @param EntityEffectAddEvent $event
     */
    public function onEffectAdd(EntityEffectAddEvent $event): void
    {
        $player = $event->getEntity();
        if ($player instanceof Player) {
            if ($this->arena->worldName != $player->getWorld()->getDisplayName()) return;
            $effect = $event->getEffect();
            if ($effect->getType() === VanillaEffects::ABSORPTION()) {
                if ($effect->getDuration() > 100) {
                    $effect->setDuration(100);
                }
                if ($effect->getAmplifier() > 2) {
                    $effect->setAmplifier(2);
                }
            }
            if ($effect->getType() === VanillaEffects::REGENERATION()) {
                if ($effect->getAmplifier() > 2) {
                    $effect->setAmplifier(2);
                }
            }
        }
    }

    /**
     * @param PlayerDropItemEvent $event
     */
    public function onItemDrop(PlayerDropItemEvent $event): void
    {
        $player = $event->getPlayer();
        if ($this->arena->worldName != $player->getWorld()->getDisplayName()) return;
        if (isset($this->arena->players[$player->getName()])) {
            $event->cancel();
        }
    }

    /**
     * @param PlayerItemHeldEvent $event
     */
    public function onPlayerHeldItem(PlayerItemHeldEvent $event): void
    {
        $player = $event->getPlayer();
        $item = $event->getItem();
        if ($this->arena->worldName != $player->getWorld()->getDisplayName()) return;
        if (isset($this->arena->spectators[$player->getName()])) {
            if ($item->getId() == $this->pl->items['leavegame']['id'] && $item->getCustomName() == $this->pl->items['leavegame']['name']) {
                $this->pl->getFormFunctions()->sendLeaveConfirm($player, $this->arena);
                $player->getInventory()->setHeldItemIndex(0);
            }
        }
    }

    /**
     * @param PlayerQuitEvent $event
     * @priority LOWEST
     */
    public function onQuit(PlayerQuitEvent $event): void
    {
        $player = $event->getPlayer();
        if (isset($this->arena->players[$player->getName()]) && !$this->arena->over) $this->arena->playerQuit($player);

        unset($this->arena->spectators[$player->getName()]);
        unset($this->arena->allPlayers[$player->getName()]);
        unset($this->arena->inGamePlayers[$player->getName()]);
    }

}