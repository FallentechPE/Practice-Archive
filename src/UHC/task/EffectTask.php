<?php


namespace UHC\task;


use pocketmine\item\Armor;
use pocketmine\scheduler\Task;
use UHC\enchants\armor\effect\BaseArmorEffectEnchant;
use UHC\Main;

class EffectTask extends Task
{

    private Main $plugin;

    public function __construct($plugin)
    {
        $this->plugin = $plugin;
    }

    public function onRun(): void{
        foreach ($this->plugin->getServer()->getOnlinePlayers() as $player){
            foreach($player->getArmorInventory()->getContents() as $item){
                if($item->hasEnchantments() and $item instanceof Armor and $item->getMaxDurability() >= 0){
                    foreach ($item->getEnchantments() as $ench){
                        $type = $ench->getType();
                        if($type instanceof BaseArmorEffectEnchant){
                            $type->onEquip($player, $ench->getLevel());
                        }
                    }
                }
            }
        }
    }

}