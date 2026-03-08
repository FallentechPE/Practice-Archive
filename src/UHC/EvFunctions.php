<?php


namespace UHC;

use JsonException;
use pocketmine\entity\Human;
use pocketmine\entity\object\ExperienceOrb;
use pocketmine\entity\object\FallingBlock;
use pocketmine\entity\object\ItemEntity;
use pocketmine\entity\object\PrimedTNT;
use pocketmine\entity\projectile\Arrow;
use pocketmine\entity\projectile\Egg;
use pocketmine\entity\projectile\EnderPearl;
use pocketmine\entity\projectile\Snowball;
use pocketmine\entity\projectile\SplashPotion;
use pocketmine\entity\Skin;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use pocketmine\world\Position;

class EvFunctions
{
    /** @var Main */
    private Main $pl;

    const SPAWN_PROTECTION = 5;

    public function __construct(Main $plugin)
    {
        $this->pl = $plugin;
    }

    public function setRank(Player $player, int $level): void
    {
        if ($player->hasPermission("no.level.ranks")) return;
        $rank = "";
        foreach ($this->pl->ranks as $data) {
            if ($data["level"] > $level) break;
            else $rank = $data["name"];
        }
        if ($rank != "") {
            $group = $this->pl->permsapi->getGroup($rank);
            if ($group !== null) {
                $oldrank = $this->pl->permsapi->getUserGroup($player->getName())->getname();
                if (strtolower($group->getName()) !== strtolower($oldrank)) {
                    $this->pl->permsapi->setRank($player->getName(), $rank);
                    $player->sendTitle("§e§oRank Upgraded!", "§e$oldrank §f=> §a{$group->getName()}");
                }
            }
        }
    }

    public function renderNameTag(Player $player): void
    {
        if (($user = $this->pl->getUserManager()->getOnlineUser($player->getName())) !== null) {
            $player->setNameTag("§7[{$user->getLevel()}]{$this->pl->staffapi->getSetRankColor($player->getName())} §a{$player->getName()}§r\n§7[§c" . (int)$player->getHealth() . "§7]" . " " . TextFormat::BOLD . TextFormat::AQUA . $this->pl->getPlayerOS($player->getName()));
        }
    }

    public function setNametag(Player $player): void
    {
        if (($user = $this->pl->getUserManager()->getOnlineUser($player->getName())) !== null) {
            $player->setNameTag("§7[{$user->getLevel()}]{$this->pl->staffapi->getSetRankColor($player->getName())} §a{$player->getName()}§r" . "\n" . TextFormat::BOLD . TextFormat::AQUA . $this->pl->getPlayerOS($player->getName()));
        }
    }

    public function getColor(string $group): string
    {
        return match (strtolower($group)) {
            "rogue" => '§7Rogue',
            "fighter" => '§7Fighter',
            "hero" => '§3Hero',
            "warrior" => '§2Warrior',
            "champion" => '§6Champion',
            "guardian" => '§4Guardian',
            "paladin" => '§9Paladin',
            "assassin" => '§cAssassin',
            "mercenary" => '§dMercenary',
            "warlord" => '§aWarLord',
            "emperor" => '§eEmperor',
            default => '',
        };
    }

    /**
     * @param Position $pos
     * @return bool
     */
    public function isInsideSpawn(Position $pos): bool
    {
        return $pos->distance($pos->getWorld()->getSpawnLocation()) <= self::SPAWN_PROTECTION;
    }

    /**
     * @param Player $player
     */
    public function checkCape(Player $player): void
    {
        if ($this->pl->staffapi->isSoftStaff($player->getName())) {
            self::addCape($player, "staff");
        }
    }

    /**
     * @param Player $player
     * @param string $type
     * @return void
     */
    public static function addCape(Player $player, string $type): void
    {
        $skin = $player->getSkin();
        if ($type === 'none') {
            try {
                $player->setSkin(new Skin($skin->getSkinId(), $skin->getSkinData(), '', $skin->getGeometryName(), $skin->getGeometryData()));
            } catch (JsonException) {
                return;
            }
            $player->sendSkin();
            return;
        }
        if ($skin->getCapeData() !== Main::$capes[$type]) {
            try {
                $player->setSkin(new Skin($skin->getSkinId(), $skin->getSkinData(), Main::$capes[$type], $skin->getGeometryName(), $skin->getGeometryData()));
            } catch (JsonException) {
                return;
            }
            $player->sendSkin();
        }
    }

    /**
     * @param string $player
     * @return bool
     */
    public function hasStaffRank(string $player): bool
    {
        return $this->pl->staffapi->hasStaffRank($player);
    }

    /**
     * @param string $msg
     */
    public function sendStaffMessage(string $msg): void
    {
        foreach ($this->pl->getServer()->getOnlinePlayers() as $player) {
            if ($this->pl->staffapi->isSoftStaff($player->getName())) {
                $player->sendMessage($msg);
            }
        }
    }

    /**
     * @param Player $killer
     * @param Player $victim
     */
    public function killReward(Player $killer, Player $victim): void
    {
        //$this->pl->addStrike($victim);
        $this->pl->strikeLightning($victim,0);
        $user = $this->pl->getUserManager()->getOnlineUser($killer->getName());
        $user1 = $this->pl->getUserManager()->getOnlineUser($victim->getName());
        $user->addKill();
        $user1->addDeath();
        if ($user->getPref()->capes_enabled) self::addCape($killer, 'W');
        if ($user1->getPref()->capes_enabled) self::addCape($victim, 'L');
        if (isset($this->pl->potpvp[$killer->getName()])) {
            unset($this->pl->potpvp[$victim->getName()]);
            $user->addPoints(25);
            $killmsg = str_replace(array("{player1}", "{player2}"), array($victim->getDisplayName() . "§7[§d{$this->pl->getPots($victim)}§7]", $killer->getDisplayName() . "§7[§f" . (int)$killer->getHealth() . "§cHP§7]§r" . "§7[§d{$this->pl->getPots($killer)}§7]"), $this->pl->deathmessages[mt_rand(0, count($this->pl->deathmessages) - 1)]);
        } else $killmsg = str_replace(array("{player1}", "{player2}"), array($victim->getDisplayName(), $killer->getDisplayName() . "§7[§f" . (int)$killer->getHealth() . "§cHP§7]§r"), $this->pl->deathmessages[mt_rand(0, count($this->pl->deathmessages) - 1)]);
        $this->pl->sendMessageToPvPWorlds("§l§6➼§c[Kill]§r§a> " . $killmsg,$killer->getWorld());
        $killer->setHealth($killer->getMaxHealth());
    }

    /**
     * @param string $name
     * @return bool
     */
    public function hasPremiumRank(string $name): bool
    {
        if ($this->hasStaffRank($name)) return true;
        $group = $this->pl->permsapi->getUserGroup($name)->getName();
        return match (strtolower($group)) {
            "youtuber", "trainee", "builder", "helper", "mod", "admin", "head-admin", "coowner", "owner" => true,
            default => false,
        };
    }

    /**
     * @param Player $player
     * @return string
     */
    public function getNormalChatFormat(Player $player): string
    {
        $group = $this->pl->permsapi->getUserGroup($player->getName())->getName();
        if (($user = $this->pl->getUserManager()->getOnlineUser($player->getName())) !== null) {
            $name = $player->getName();
            if ($this->pl->staffapi->hasStaffRank($name)) $name = "§l" . $player->getName() . "§r";
            return "§l{$this->getArrow2($group, $player->getName())} §e{$user->getLevel()} §r{$this->getColor($group)} {$this->pl->staffapi->getSetRankColor($player->getName())} {$user->getSelectedTitle()}§a$name {$this->getArrow($player->getName())} ";
        } else return "";
    }

    /**
     * @param string $group
     * @param string $player
     * @return string
     */
    public function getArrow2(string $group, string $player): string
    {
        if ($this->pl->staffapi->hasStaffRank($player)) return '§f>';
        return match (strtolower($group)) {
            "rogue", "fighter" => '§7➼',
            default => '§f>',
        };
    }

    /**
     * @param string $player
     * @return string
     */
    public function getArrow(string $player): string
    {
        if ($this->pl->staffapi->hasStaffRank($player)) return '§e>>§r§e';
        else    return '§f>>';
    }

    /**
     * @return array
     */
    public function getEntityCount(): array
    {
        $ret = [0, 0, 0];
        foreach ($this->pl->getServer()->getWorldManager()->getWorlds() as $level) {
            foreach ($level->getEntities() as $entity) {
                if ($entity instanceof Human) {
                    $ret[0]++;
                } else {
                    $ret[2]++;
                }
            }
        }
        return $ret;
    }

    /**
     * @return array
     */
    public function getPreciseEntityCount(): array
    {
        $ret['creature'] = 0;
        $ret['arrow'] = 0;
        $ret['splash'] = 0;
        $ret['ptnt'] = 0;
        $ret['epearl'] = 0;
        $ret['snowball'] = 0;
        $ret['egg'] = 0;
        $ret['exporb'] = 0;
        $ret['itementity'] = 0;
        $ret['basepet'] = 0;
        $ret['fblock'] = 0;
        $ret['other'] = 0;
        foreach ($this->pl->getServer()->getWorldManager()->getWorlds() as $level) {
            foreach ($level->getEntities() as $entity) {
                if ($entity instanceof Human) continue;
                if ($entity instanceof Arrow) {
                    $ret['arrow']++;
                } else if ($entity instanceof SplashPotion) {
                    $ret['splash']++;
                } else if ($entity instanceof PrimedTNT) {
                    $ret['ptnt']++;
                } else if ($entity instanceof EnderPearl) {
                    $ret['epearl']++;
                } else if ($entity instanceof Snowball) {
                    $ret['snowball']++;
                } else if ($entity instanceof Egg) {
                    $ret['egg']++;
                } else if ($entity instanceof ExperienceOrb) {
                    $ret['exporb']++;
                } else if ($entity instanceof ItemEntity) {
                    $ret['itementity']++;
                } else if ($entity instanceof FallingBlock) {
                    $ret['fblock']++;
                } else {
                    $ret['other']++;
                }
            }
        }
        return $ret;
    }

    /**
     * @return array
     */
    public function getItemEntityCount(): array
    {
        $ret = [];
        foreach ($this->pl->getServer()->getWorldManager()->getWorlds() as $level) {
            foreach ($level->getEntities() as $entity) {
                if ($entity instanceof ItemEntity) {
                    if (!isset($ret[$level->getDisplayName()])) $ret[$level->getDisplayName()] = 1;
                    else $ret[$level->getDisplayName()] += 1;
                }
            }
        }
        return $ret;
    }

    /**
     * @return int
     */
    public function removeMobs(): int
    {
        $i = 0;
        foreach ($this->pl->getServer()->getWorldManager()->getWorlds() as $level) {
            foreach ($level->getEntities() as $entity) {
                if (!($entity instanceof Human)) {
                    $entity->close();
                    $i++;
                }
            }
        }
        return $i;
    }

    /**
     * @return int
     */
    public function removeEntities(): int
    {
        $i = 0;
        foreach ($this->pl->getServer()->getWorldManager()->getWorlds() as $level) {
            foreach ($level->getEntities() as $entity) {
                if (!$entity instanceof EnderPearl && !($entity instanceof Human)) {
                    $entity->close();
                    $i++;
                }
            }
        }
        return $i;
    }

}