<?php


namespace UHC\enchants\armor;


use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\Player;

class Cursed extends BaseArmorEnchant
{

    static int $id = 128;

    public function getLevel(int $level = 1): int
    {
        if ($level <= 3) return 0;
        elseif ($level <= 5) return 1;
        elseif ($level <= 8) return 2;
        else return 3;
    }

    public function isApplicableTo(Player $holder): bool
    {
        return mt_rand(1, 35) === 1;
    }

    /**
     * @param Player $attacker
     * @param Player $victim
     * @param int $enchantmentLevel
     */
    public function onActivation(Player $attacker, Player $victim, int $enchantmentLevel): void
    {
        $attacker->getEffects()->remove(VanillaEffects::REGENERATION());
        $attacker->getEffects()->remove(VanillaEffects::HEALTH_BOOST());
        $this->sendActivation($victim, "§bCursed §aActivated!");
        $this->sendActivation($attacker, "§cStruck by §bCursed §cEnchant! Health Effects removed");
        $effect = new EffectInstance(VanillaEffects::WITHER(), $this->getDuration($enchantmentLevel), $this->getLevel($enchantmentLevel), false);
        $attacker->getEffects()->add($effect);
    }

}