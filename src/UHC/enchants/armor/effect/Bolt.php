<?php


namespace UHC\enchants\armor\effect;


use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\Player;

class Bolt extends BaseArmorEffectEnchant
{

    static int $id = 153;

    public function isApplicableTo(Player $holder): bool
    {
        return !$holder->getEffects()->has(VanillaEffects::SPEED());
    }

    public function onEquip(Player $holder, int $enchantmentLevel): void
    {
        $effect = new EffectInstance(VanillaEffects::SPEED(), 15 * 20, $this->getLevel($enchantmentLevel, 2), false);
        $holder->getEffects()->add($effect);
    }

}