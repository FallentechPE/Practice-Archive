<?php


namespace UHC\item;


use pocketmine\data\bedrock\PotionTypeIdMap;
use pocketmine\data\bedrock\PotionTypeIds;
use pocketmine\data\SavedDataLoadingException;
use pocketmine\entity\EntityFactory;
use pocketmine\item\ItemFactory;
use pocketmine\item\ItemIdentifier;
use pocketmine\item\ItemIds;
use pocketmine\item\PotionType;
use pocketmine\item\ToolTier;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\entity\EntityDataHelper as Helper;
use pocketmine\world\World;

class IFactory
{

    /** @var string[] */
    public const ITEM_CLASSES = [
    ];

    public function init(): void
    {
        $inst = ItemFactory::getInstance();
        foreach (self::ITEM_CLASSES as $class) {
            ItemFactory::getInstance()->register(new $class(), true); //addcreativeitem in constructor of the item class
        }

        foreach (PotionType::getAll() as $type) {
            $typeId = PotionTypeIdMap::getInstance()->toId($type);
            $inst->register(new BetterPotion(new ItemIdentifier(ItemIds::POTION, $typeId), $type->getDisplayName() . " Potion", $type), true);
            $inst->register(new SPotion(new ItemIdentifier(ItemIds::SPLASH_POTION, $typeId), $type->getDisplayName() . " Splash Potion", $type), true);
        }
        $inst->register(new DSword(new ItemIdentifier(ItemIds::DIAMOND_SWORD, 0), "Diamond Sword", ToolTier::DIAMOND()), true);
        $inst->register(new DSword(new ItemIdentifier(ItemIds::GOLDEN_SWORD, 0), "Golden Sword", ToolTier::GOLD()), true);
        $inst->register(new DSword(new ItemIdentifier(ItemIds::IRON_SWORD, 0), "Iron Sword", ToolTier::IRON()), true);
        $inst->register(new DSword(new ItemIdentifier(ItemIds::STONE_SWORD, 0), "Stone Sword", ToolTier::STONE()), true);
        $inst->register(new DSword(new ItemIdentifier(ItemIds::WOODEN_SWORD, 0), "Wooden Sword", ToolTier::WOOD()), true);
        $inst->register(new Crossbow(new ItemIdentifier(575, 0), "Crosbow"),true);

        $entf = EntityFactory::getInstance();

        $entf->register(BetterSplashPotion::class, function (World $world, CompoundTag $nbt): BetterSplashPotion{
            $potionType = PotionTypeIdMap::getInstance()->fromId($nbt->getShort("PotionId", PotionTypeIds::STRONG_HEALING));
            if($potionType === null){
                throw new SavedDataLoadingException("no such potion type");
            }
            return new BetterSplashPotion(Helper::parseLocation($nbt, $world), null, $potionType, $nbt);
        },['ThrownPotion', 'minecraft:potion', 'thrownpotion']);
    }

}