<?php


namespace UHC\item;

use pocketmine\entity\Entity;
use pocketmine\item\Sword;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

class DSword extends Sword
{

    public function onAttackEntity(Entity $victim): bool
    {
        if ($victim->getHealth() <= 0 && $victim instanceof Player) {
            $lore = $this->getLore();
            $str = "§r§7Players Killed: ";
            if (empty($lore)) {
                $this->setLore(["", $str . "1"]);
            } else {
                $count = substr(TextFormat::clean($lore[1]), 16);
                $count = (int)str_replace(",", "", $count) + 1;
                $this->setLore(["", $str . number_format($count)]);
            }
        }
        return parent::onAttackEntity($victim);
    }

}