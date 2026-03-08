<?php


namespace UHC\enchants\sword;


use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\player\Player;
use UHC\enchants\BaseEnchantment;

class Disorder extends BaseMeleeEnchant
{

    static int $id = 178;

    /**
     * @param Player $holder
     * @return bool
     */
    public function isApplicableTo(Player $holder): bool
    {
        return mt_rand(1, 50) === 1;
    }

    /**
     * @param Player $player
     * @param Player $attacker
     * @param EntityDamageEvent $ev
     * @param int $enchantmentlevel
     */
    public function onActivation(Player $player, Player $attacker, EntityDamageEvent $ev, int $enchantmentlevel): void
    {
        $hitem = $attacker->getInventory()->getItemInHand();
        if (!BaseEnchantment::hasEnchantment($hitem, DisorderProtection::$id)) {
            $attacker->getEffects()->remove(VanillaEffects::REGENERATION());
            $attacker->getEffects()->remove(VanillaEffects::HEALTH_BOOST());
            $this->sendActivation($attacker, "§cStruck by §bDisorder §cEnchant! Health Effects removed");
            $this->sendActivation($player, "§bDisorder §aActivated!");
            $effect = new EffectInstance(VanillaEffects::WITHER(), $enchantmentlevel * 2 * 20, $this->getLevel($enchantmentlevel), false);
            $attacker->getEffects()->add($effect);
            $slot = mt_rand(10, 25);
            $temp = $attacker->getInventory()->getItem($slot);
            $attacker->getInventory()->setItem($slot, $hitem);
            $attacker->getInventory()->setItemInHand($temp);
        } else $this->sendActivation($player, "§bDisorder §cDeactivated! Player has Disorder Protection!");
    }

}