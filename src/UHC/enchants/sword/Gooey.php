<?php


namespace UHC\enchants\sword;


use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\player\Player;

class Gooey extends BaseMeleeEnchant
{

    static int $id = 103;

    /**
     * @param Player $player
     * @param Player $attacker
     * @param EntityDamageEvent $ev
     * @param int $enchantmentlevel
     */
    public function onActivation(Player $player, Player $attacker, EntityDamageEvent $ev, int $enchantmentlevel): void
    {
        $this->sendActivation($attacker, "§cStruck by §bGooey §cEnchant!");
        $this->sendActivation($player, "§bGooey §aActivated!");
        if ($ev instanceof EntityDamageByEntityEvent) $ev->setKnockBack(0.8);
    }

}