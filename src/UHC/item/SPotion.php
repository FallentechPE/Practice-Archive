<?php


namespace UHC\item;


use pocketmine\entity\Location;
use pocketmine\entity\projectile\Throwable;
use pocketmine\item\ItemIdentifier;
use pocketmine\item\PotionType;
use pocketmine\item\SplashPotion;
use pocketmine\player\Player;

class SPotion extends SplashPotion
{
    private PotionType $potionType;
    public function __construct(ItemIdentifier $identifier, string $name, PotionType $potionType){
        parent::__construct($identifier, $name,$potionType);
        $this->potionType = $potionType;
    }

    /**
     * @return float
     */
    public function getThrowForce(): float
    {
        return 0.5;
    }

    public function createEntity(Location $location, Player $thrower): Throwable
    {
        return new BetterSplashPotion($location,$thrower,$this->potionType);
    }

}