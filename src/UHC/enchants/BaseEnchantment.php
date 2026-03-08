<?php


namespace UHC\enchants;


use pocketmine\data\bedrock\EnchantmentIdMap;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\ItemFlags;
use pocketmine\item\enchantment\StringToEnchantmentParser;
use pocketmine\item\Item;
use pocketmine\player\Player;
use UHC\Main;

abstract class BaseEnchantment extends Enchantment
{
    /** @var Main $pl */
    public Main $pl;
    /** @var int */
    public const MAX_LEVEL = 5;

    const TYPE_HAND = 0;
    const TYPE_ANY_INVENTORY = 1;
    const TYPE_INVENTORY = 2;
    const TYPE_ARMOR_INVENTORY = 3;
    const TYPE_HELMET = 4;
    const TYPE_CHESTPLATE = 5;
    const TYPE_LEGGINGS = 6;
    const TYPE_BOOTS = 7;

    const ITEM_TYPE_GLOBAL = 0;
    const ITEM_TYPE_DAMAGEABLE = 1;
    const ITEM_TYPE_WEAPON = 2;
    const ITEM_TYPE_SWORD = 3;
    const ITEM_TYPE_BOW = 4;
    const ITEM_TYPE_TOOLS = 5;
    const ITEM_TYPE_PICKAXE = 6;
    const ITEM_TYPE_AXE = 7;
    const ITEM_TYPE_SHOVEL = 8;
    const ITEM_TYPE_HOE = 9;
    const ITEM_TYPE_ARMOR = 10;
    const ITEM_TYPE_HELMET = 11;
    const ITEM_TYPE_CHESTPLATE = 12;
    const ITEM_TYPE_LEGGINGS = 13;
    const ITEM_TYPE_BOOTS = 14;
    const ITEM_TYPE_COMPASS = 15;


    /**
     * @param Main $plugin
     * @param int $id
     * @param string $name
     * @param int $rarity
     * @param int $slot
     * @param int $maxLevel
     */
    public function __construct(Main $plugin, int $id, string $name, int $rarity, int $slot, int $maxLevel)
    {
        $this->pl = $plugin;
        parent::__construct($name, $rarity, ItemFlags::ALL, ItemFlags::ALL, $maxLevel);
    }

    /**
     * @param Item $item
     * @param int $id
     * @return bool
     */
    public static function hasEnchantment(Item $item, int $id): bool
    {
        $ench = EnchantmentIdMap::getInstance()->fromId($id);
        if ($ench !== null) {
            return $item->hasEnchantment($ench);
        }
        return false;
    }

    /**
     * @param Item $item
     * @param array $ids
     * @return bool
     */
    public static function hasAnyEnchantment(Item $item, array $ids): bool
    {
        foreach ($ids as $id) {
            if (BaseEnchantment::hasEnchantment($item, $id)) return true;
        }
        return false;
    }

    /**
     * @param Item $item
     * @param int $id
     * @return int
     */
    public static function getEnchantmentLevel(Item $item, int $id): int
    {
        return $item->getEnchantmentLevel(EnchantmentIdMap::getInstance()->fromId($id));
    }

    /**
     * @param EnchantmentInstance $enchantment
     * @return int
     */
    public static function getEnchantmentId(EnchantmentInstance $enchantment): int
    {
        return EnchantmentIdMap::getInstance()->toId($enchantment->getType());
    }

    /**
     * @param int $id
     * @return Enchantment|null
     */
    public static function getEnchantment(int $id): ?Enchantment
    {
        return EnchantmentIdMap::getInstance()->fromId($id);
    }

    /**
     * @param $ench
     * @return EnchantmentInstance|null
     */
    public static function parse($ench): ?EnchantmentInstance
    {
        if (is_numeric($ench)) {
            $enchantment = EnchantmentIdMap::getInstance()->fromId((int)$ench);
        } else {
            $enchantment = StringToEnchantmentParser::getInstance()->parse($ench);
        }
        return ($enchantment === null) ? null : new EnchantmentInstance($enchantment);
    }

    /**
     * @param Player $player
     * @param string $msg
     */
    public function sendActivation(Player $player, string $msg): void
    {
        if (($user = $this->pl->getUserManager()->getOnlineUser($player->getName())) !== null) {
            $type = $user->getPref()->ce_act_type;
            if ($type === 1) {
                $player->sendTip($msg);
            } elseif ($type === 2) {
                $player->sendMessage($msg);
            }
        }
    }

    public function getDuration(int $level = 1): int
    {
        return ceil($level / 2) * 20;
    }

    public function getLevel(int $level = 1): int
    {
        return (($int = ceil($level / 2)) > self::MAX_LEVEL) ? self::MAX_LEVEL : $int;
    }

    /**
     * @return Main
     */
    public function getPlugin(): Main
    {
        return $this->pl;
    }

    /**
     * @param Player $holder
     * @return bool
     */
    abstract public function isApplicableTo(Player $holder): bool;

}