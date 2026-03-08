<?php


namespace UHC\enchants\armor\effect;


use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\Player;

class Infuriate extends BaseArmorEffectEnchant
{

    static int $id = 152;

    public function isApplicableTo(Player $holder): bool
    {
        return !$holder->getEffects()->has(VanillaEffects::STRENGTH());
    }

    public function getLevel(int $level = 1, int $diff = 0): int
    {
        if ($level <= 3) return 0;
        elseif ($level <= 8) return 1;
        else return 2;
    }

    public function onEquip(Player $holder, int $enchantmentLevel): void
    {
        $effect = new EffectInstance(VanillaEffects::STRENGTH(), 15 * 20, $this->getLevel($enchantmentLevel), false);
        $holder->getEffects()->add($effect);
    }

}