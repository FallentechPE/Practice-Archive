<?php


namespace UHC\enchants\armor\effect;


use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\Player;

class Jumper extends BaseArmorEffectEnchant
{

    static int $id = 160;

    public function isApplicableTo(Player $holder): bool
    {
        if ($holder->getEffects()->has(VanillaEffects::JUMP_BOOST())) return false;
        else {
            return !in_array($holder->getWorld()->getDisplayName(), [], true);
        }
    }

    public function onEquip(Player $holder, int $enchantmentLevel): void
    {
        $effect = new EffectInstance(VanillaEffects::JUMP_BOOST(), 15 * 20, $this->getLevel($enchantmentLevel, 1), false);
        $holder->getEffects()->add($effect);
    }

}