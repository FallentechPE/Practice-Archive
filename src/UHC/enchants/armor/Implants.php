<?php


namespace UHC\enchants\armor;


use pocketmine\player\Player;

class Implants extends BaseArmorEnchant
{

    static int $id = 133;

    public function isApplicableTo(Player $holder): bool
    {
        return true;
    }

    /**
     * @param Player $attacker
     * @param Player $victim
     * @param int $enchantmentLevel
     */
    public function onActivation(Player $attacker, Player $victim, int $enchantmentLevel): void
    {
        if ($victim->getHungerManager()->getFood() < 18) {
            $victim->getHungerManager()->setFood($victim->getHungerManager()->getFood() + 0.2);
        }
    }

}