<?php


namespace UHC\enchants\armor;


use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\Player;

class Frozen extends BaseArmorEnchant
{

    static int $id = 126;

    /**
     * @param Player $attacker
     * @param Player $victim
     * @param int $enchantmentLevel
     */
    public function onActivation(Player $attacker, Player $victim, int $enchantmentLevel): void
    {
        $this->sendActivation($victim, "§bFrozen §aActivated!");
        $this->sendActivation($attacker, "§cStruck by §bFrozen §cEnchant!");
        $effect = new EffectInstance(VanillaEffects::MINING_FATIGUE(), $this->getDuration($enchantmentLevel), $this->getLevel($enchantmentLevel), false);
        $attacker->getEffects()->add($effect);
        $effect = new EffectInstance(VanillaEffects::BLINDNESS(), $this->getDuration($enchantmentLevel), $this->getLevel($enchantmentLevel), false);
        $attacker->getEffects()->add($effect);
    }

}