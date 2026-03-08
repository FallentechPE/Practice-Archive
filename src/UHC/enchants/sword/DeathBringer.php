<?php


namespace UHC\enchants\sword;

use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\player\Player;

class DeathBringer extends BaseMeleeEnchant
{

    static int $id = 102;

    public function onActivation(Player $player, Player $attacker, EntityDamageEvent $ev, int $enchantmentlevel): void
    {
        $ev->setModifier($ev->getBaseDamage() * 0.5, 102);
        $this->sendActivation($attacker, "§cStruck by §bDeathBringer §cEnchant!");
        $this->sendActivation($player, "§bDeathBringer §aActivated!");
    }

}