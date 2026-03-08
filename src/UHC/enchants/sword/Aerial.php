<?php


namespace UHC\enchants\sword;


use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\player\Player;

class Aerial extends BaseMeleeEnchant
{

    static int $id = 112;

    public function onActivation(Player $player, Player $attacker, EntityDamageEvent $ev, int $enchantmentlevel): void
    {
        $pos1 = $attacker->getPosition()->getY();
        $pos2 = $player->getPosition()->getY();
        $hb = $player->getWorld()->getHighestBlockAt($player->getPosition()->getFloorX(), $player->getPosition()->getFloorZ());
        if (($pos2 > $pos1) or (($hb + 2) < $pos2)) {
            $this->sendActivation($player, "§bAerial §aActivated!");
            $effect = new EffectInstance(VanillaEffects::STRENGTH(), $enchantmentlevel * 2 * 20, $this->getLevel($enchantmentlevel), false);
            $player->getEffects()->add($effect);
            $ev->setModifier((($ev->getFinalDamage() * (1 + 0.10 * $this->getLevel($enchantmentlevel))) - $ev->getFinalDamage()), 112);
        }
    }
}