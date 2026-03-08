<?php

namespace UHC\item;

use pocketmine\item\Item;
use pocketmine\item\Potion;
use pocketmine\item\VanillaItems;

class BetterPotion extends Potion
{

    /**
     * @return Item
     */
    public function getResidue(): Item
    {
        return VanillaItems::AIR();
    }

}