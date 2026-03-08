<?php


namespace UHC\enchants\sword;


use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\player\Player;

class Poison extends BaseMeleeEnchant
{

    static int $id = 104;

    /**
     * @param Player $player
     * @param Player $attacker
     * @param EntityDamageEvent $ev
     * @param int $enchantmentlevel
     */
    public function onActivation(Player $player, Player $attacker, EntityDamageEvent $ev, int $enchantmentlevel): void
    {
        $attacker->getEffects()->remove(VanillaEffects::REGENERATION());
        $attacker->getEffects()->remove(VanillaEffects::HEALTH_BOOST());
        $this->sendActivation($attacker, "§cStruck by §bPoison §cEnchant! Health Effects removed");
        $this->sendActivation($player, "§bPoison §aActivated!");
        $effect = new EffectInstance(VanillaEffects::POISON(), $enchantmentlevel * 2 * 20, $this->getLevel($enchantmentlevel), false);
        $attacker->getEffects()->add($effect);
    }

}