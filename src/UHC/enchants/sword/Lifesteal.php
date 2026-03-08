<?php


namespace UHC\enchants\sword;


use pocketmine\entity\effect\VanillaEffects;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\player\Player;
use UHC\enchants\armor\LifeShield;
use UHC\enchants\BaseEnchantment;

class Lifesteal extends BaseMeleeEnchant
{

    static int $id = 100;

    /**
     * @param Player $player
     * @param Player $attacker
     * @param EntityDamageEvent $ev
     * @param int $enchantmentlevel
     */
    public function onActivation(Player $player, Player $attacker, EntityDamageEvent $ev, int $enchantmentlevel): void
    {
        $this->sendActivation($player, "§bLifeSteal §aActivated!");

        if (BaseEnchantment::getEnchantmentLevel($attacker->getArmorInventory()->getChestplate(), LifeShield::$id) > 0 && mt_rand(1, 4) === 1) {
            $this->sendActivation($player, "§bLifeSteal §cDeactivated by LifeShield Enchant!");
            return;
        }

        $attacker->getEffects()->remove(VanillaEffects::REGENERATION());
        $attacker->getEffects()->remove(VanillaEffects::HEALTH_BOOST());

        $this->sendActivation($attacker, "§cStruck by §bLifeSteal §cEnchant! Health Effects removed");

        $health2 = $attacker->getHealth();
        $health1 = $player->getHealth();

        if ($health2 >= 20) {
            $attacker->setHealth(19);
        } elseif ($health2 > 15) {
            $attacker->setHealth(14);
        } elseif ($health2 < 12 && $health2 > 6) {
            $attacker->setHealth(5);
        } elseif ($health2 < 3 && $health2 > 1) {
            $attacker->kill();
        }

        if ($health1 >= 15) {
            $player->setHealth($health1 + 2);
        } elseif ($health1 < 12 && $health1 > 7) {
            $player->setHealth(14);
        } elseif ($health1 < 4 && $health1 > 1) {
            $player->setHealth(7);
        }
    }

}