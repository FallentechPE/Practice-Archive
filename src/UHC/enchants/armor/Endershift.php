<?php


namespace UHC\enchants\armor;


use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\Player;

class Endershift extends BaseArmorEnchant
{

    static int $id = 129;

    /**
     * @param Player $attacker
     * @param Player $victim
     * @param int $enchantmentLevel
     */
    public function onActivation(Player $attacker, Player $victim, int $enchantmentLevel): void
    {
        if ($victim->getHealth() < ($victim->getMaxHealth() / 2)) {
            $this->sendActivation($victim, "§bEndershift §aActivated!");
            $this->sendActivation($attacker, "§cStruck by §bEndershift §cEnchant!");
            $effect = new EffectInstance(VanillaEffects::SPEED(), $enchantmentLevel * 20, $this->getLevel($enchantmentLevel), false);
            $victim->getEffects()->add($effect);
            $victim->setHealth($victim->getHealth() + (0.20 * $enchantmentLevel));
        }
    }

}