<?php


namespace UHC\enchants\sword;


use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\player\Player;

class Thunderbolt extends BaseMeleeEnchant
{

    static int $id = 179;

    public function isApplicableTo(Player $holder): bool
    {
        return mt_rand(1, 70) === 1;
    }

    public function onActivation(Player $player, Player $attacker, EntityDamageEvent $ev, int $enchantmentlevel): void
    {
        $attacker->getEffects()->remove(VanillaEffects::REGENERATION());
        $attacker->getEffects()->remove(VanillaEffects::HEALTH_BOOST());
        $this->sendActivation($attacker, "§cStruck by §bThunderbolt §cEnchant! Health Effects removed");
        $this->sendActivation($player, "§bThunderbolt §aActivated!");
        $effect = new EffectInstance(VanillaEffects::NAUSEA(), $enchantmentlevel * 2 * 20, $this->getLevel($enchantmentlevel), false);
        $attacker->getEffects()->add($effect);
        $this->pl->strikeLightning($attacker, 5);
    }

}