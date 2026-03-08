<?php


namespace UHC;


use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\item\Durable;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\item\ItemIdentifier;
use pocketmine\item\PotionType;
use pocketmine\item\VanillaItems;
use pocketmine\nbt\tag\ListTag;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use UHC\enchants\BaseEnchantment;
use UHC\duel\DuelArena;
use UHC\duel\DuelArenaManager;
use UHC\item\SPotion;

class Manager
{
    /** @var Main */
    public Main $pl;
    /** @var DuelArenaManager|null */
    public ?DuelArenaManager $duam = null;


    /**
     * Manager constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->pl = $plugin;
        $this->duam = new DuelArenaManager($plugin, $this);
    }

    public function init(): void
    {
        $this->duam->init();
    }

    /**
     * @param Player $player
     * @param Player $dueler
     * @param string $type
     */
    public function joinDuelQueueInvite(Player $player, Player $dueler, string $type): void
    {
        $this->getDuelArenaManager()->joinQueueInvite($player, $dueler, $type);
    }

    /**
     * @param Player $player
     * @param string $type
     */
    public function joinDuelQueue(Player $player, string $type): void
    {
        $this->getDuelArenaManager()->joinQueue($player, $type);
        foreach ($this->pl->getServer()->getWorldManager()->getDefaultWorld()->getPlayers() as $player1) {
            $player1->sendTip("➼ §o§a{$player->getDisplayName()} §ejoined the §a" . ucfirst($type) . " §b§lDuel §r§equeue");
        }
    }

    /**
     * @return DuelArenaManager|null
     */
    public function getDuelArenaManager(): ?DuelArenaManager
    {
        return $this->duam;
    }

    /**
     * @param Player $player
     * @return bool|DuelArenaManager|null
     */
    public function isInQueue(Player $player): DuelArenaManager|bool|null
    {
        if ($this->duam->isInQueue($player)) return $this->duam;
        else return false;
    }

    /**
     * @param Player $player
     */
    public function leaveQueues(Player $player): void
    {
        if ($this->duam->isInQueue($player)) {
            $this->duam->leaveQueue($player);
        }
    }

    /**
     * @param Player $player
     * @return DuelArena|null
     */
    public function getPlayerArena(Player $player): ?DuelArena
    {
        foreach ($this->duam->arenas as $arena) {
            if ($arena->isPlayerInArena($player)) {
                return $arena;
            }
        }
        return null;
    }

    /**
     * @param String $world
     * @return bool
     */
    public function isAnArena(string $world): bool
    {
        if ($world == Main::DUEL_WORLD) return true;
        elseif ($world == Main::POTPVP_WORLD) return true;
        elseif ($world == MAIN::CEPVP_WORLD) return true;
        return false;
    }

    /**
     * @param Player $player
     */
    public function resetPlayer(Player $player): void
    {
        $this->clearInv($player);
        $player->setGamemode(GameMode::ADVENTURE());
        $player->setHealth(20);
        $player->getHungerManager()->setFood(20);
        $player->getXpManager()->setCurrentTotalXp(0);
    }

    /**
     * @param Player $player
     */
    public function clearInv(Player $player): void
    {
        $player->getInventory()->setItemInHand(VanillaItems::AIR());
        $player->getInventory()->clearAll();
        $player->getArmorInventory()->clearAll();
        $player->getCursorInventory()->clearAll();
        $player->getCraftingGrid()->clearAll();
        $player->getInventory()->setHeldItemIndex(0);
        self::removeAllEffects($player);
    }

    public static function removeAllEffects(Player $player): void
    {
        foreach ($player->getEffects() as $effect) {
            if ($effect !== VanillaEffects::NIGHT_VISION()) {
                $player->getEffects()->remove($effect->getId());
            }
        }
    }

    /**
     * @param Player $player
     */
    public function joinPotPvP(Player $player): void
    {
        $this->pl->getManager()->resetPlayer($player);
        $this->setPotKit($player);
        $this->teleportPotPvP($player);
    }

    /**
     * @param Player $player
     */
    public function teleportPotPvP(Player $player): void
    {
        if (!$this->pl->getServer()->getWorldManager()->isWorldLoaded(Main::POTPVP_WORLD)) {
            if (!$this->pl->getServer()->getWorldManager()->loadWorld(Main::POTPVP_WORLD, true)) return;
        }
        $player->teleport($this->pl->getServer()->getWorldManager()->getWorldByName(Main::POTPVP_WORLD)->getSafeSpawn(), 0, 0);
        foreach ($this->pl->getServer()->getWorldManager()->getDefaultWorld()->getPlayers() as $player1) {
            $player1->sendPopup("➼ §o§a{$player->getDisplayName()} §ejoined the §b§lPotPvP §r§eArena");
        }
        $this->pl->potpvp[$player->getName()] = $player;
        $this->pl->displayType();
        $player->sendMessage("§eTeleported to PotPvP arena! §aUse /rekit to get the kit again!");
        $player->sendTitle("§c§lPotPvP", "§aTeaming §7or §bInterrupting §cis not allowed\n§aIt will get you banned (legit).", 20, 20, 20);
    }

    /**
     * @param Player $player
     */
    public function setPotKit(Player $player): void
    {
        $inv = $player->getInventory();
        $arm = $player->getArmorInventory();
        $effect = new EffectInstance(VanillaEffects::SPEED(), 60 * 60 * 20, 0, false);
        $player->getEffects()->add($effect);
        $item = VanillaItems::DIAMOND_SWORD();
        $unbreaking = new EnchantmentInstance(VanillaEnchantments::UNBREAKING(), 10);
        $item->addEnchantment($unbreaking);
        $item->setCustomName("§r§b§lPotPvP");
        $inv->setItem(0, $item);
        $item = VanillaItems::ENDER_PEARL()->setCount(16);
        $inv->setItem(1, $item);
        $pitem = VanillaItems::STRONG_HEALING_SPLASH_POTION();
        $pitem = new SPotion(new ItemIdentifier($pitem->getId(),$pitem->getMeta()),"potion",PotionType::STRONG_HEALING());
        $inv->setItem(2, $pitem);
        $inv->setItem(3, $pitem);
        $inv->setItem(4, $pitem);
        $inv->setItem(5, $pitem);
        $inv->setItem(6, $pitem);
        $inv->setItem(7, $pitem);
        $inv->setItem(8, $pitem);
        self::fillInventory($player, $pitem);

        $arm->setHelmet(VanillaItems::DIAMOND_HELMET()->addEnchantment($unbreaking));
        $arm->setChestplate(VanillaItems::DIAMOND_CHESTPLATE()->addEnchantment($unbreaking));
        $arm->setLeggings(VanillaItems::DIAMOND_LEGGINGS()->addEnchantment($unbreaking));
        $arm->setBoots(VanillaItems::DIAMOND_BOOTS()->addEnchantment($unbreaking));
    }

    /**
     * @param Player $player
     * @param Item $item
     */
    public static function fillInventory(Player $player, Item $item): void
    {
        $item->setCount($item->getMaxStackSize());
        while (true) {
            if ($player->getInventory()->canAddItem($item)) {
                $player->getInventory()->addItem($item);
            } else break;
        }
    }

    /**
     * @param Player $player
     */
    public function setHubItems(Player $player): void
    {
        $inv = $player->getInventory();
        $inv->setHeldItemIndex(1);
        $inv->setItem(0, $this->pl->giveItem("selector"));
        $inv->setItem(4, $this->pl->giveItem("profile"));
        $inv->setItem(5, $this->fakeEnchant($this->pl->giveItem("arsp")));
        $inv->setItem(6, $this->fakeEnchant($this->pl->giveItem("invite")));
        $inv->setItem(7, $this->fakeEnchant($this->pl->giveItem("titles")));
        $inv->setItem(8, $this->fakeEnchant($this->pl->giveItem("hide")));
    }

    /**
     * @param Item $item
     * @return Item
     */
    public function fakeEnchant(Item $item): Item
    {
        $item->setNamedTag($item->getNamedTag()->setTag(Item::TAG_ENCH, new ListTag()));
        return $item;
    }

    public function joinCePvP(Player $player): void
    {
        $this->pl->getManager()->resetPlayer($player);
        $this->setCeKit($player);
        $this->teleportCePvP($player);
    }

    public function teleportCePvP(Player $player): void
    {
        if (!$this->pl->getServer()->getWorldManager()->isWorldLoaded(Main::CEPVP_WORLD)) {
            if (!$this->pl->getServer()->getWorldManager()->loadWorld(Main::CEPVP_WORLD, true)) return;
        }
        $player->teleport($this->pl->getServer()->getWorldManager()->getWorldByName(Main::CEPVP_WORLD)->getSafeSpawn(), 0, 0);
        foreach ($this->pl->getServer()->getWorldManager()->getDefaultWorld()->getPlayers() as $player1) {
            $player1->sendPopup("➼ §o§a{$player->getDisplayName()} §ejoined the §b§lCePvP §r§eArena");
        }
        $this->pl->cepvp[$player->getName()] = $player;
        $this->pl->displayType();
        $player->sendMessage("§eTeleported to CePvP arena!");
        $player->sendTitle("§c§lCePvP", "§aTeaming §7or §bInterrupting §cis not allowed\n§aIt will get you banned (legit).", 20, 20, 20);
    }

    public function setCeKit(Player $player): void
    {
        $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
        $inv = $player->getInventory();
        $arm = $player->getArmorInventory();
        //$effect = new EffectInstance(VanillaEffects::SPEED(), 60 * 60 * 20, 0, false);
        //$player->getEffects()->add($effect);
        $item = VanillaItems::DIAMOND_SWORD();
        $unbreaking = new EnchantmentInstance(VanillaEnchantments::UNBREAKING(), 10);
        $sharpness = new EnchantmentInstance(VanillaEnchantments::SHARPNESS(),10);
        $protection = new EnchantmentInstance(VanillaEnchantments::PROTECTION(),10);
        $item->addEnchantment($unbreaking);
        $item->addEnchantment($sharpness);
        $CESwordList = $this->decryptPrefCES($user->getpref()->sword_ces);
        $this->applyAllEnchants($CESwordList,$item);
        $item->setCustomName("§r§b§lCePvP");
        $item = $this->setEnchantmentNames($item, false);
        $inv->setItem(0, $item);
        $item = VanillaItems::ENDER_PEARL()->setCount(16);
        $inv->setItem(1, $item);
        //$item = new Crossbow(new ItemIdentifier(471,0),"Crossbow");
        //$inv->setItem(2, $item);
        //$inv->setitem(3,VanillaItems::ARROW()->setCount(64));
        $pitem = VanillaItems::STRONG_HEALING_SPLASH_POTION();
        $pitem = new SPotion(new ItemIdentifier($pitem->getId(),$pitem->getMeta()),"potion",PotionType::STRONG_HEALING());
        $inv->setItem(2, $pitem);
        $inv->setItem(3, $pitem);
        $inv->setItem(4, $pitem);
        $inv->setItem(5, $pitem);
        $inv->setItem(6, $pitem);
        $inv->setItem(7, $pitem);
        $item = VanillaItems::ENCHANTED_GOLDEN_APPLE()->setCount(10);
        $inv->setItem(8, $item);
        self::fillInventory($player, $pitem);
        $armor = VanillaItems::DIAMOND_HELMET();
        $armor->addEnchantment($protection);
        $this->applyAllEnchants($this->decryptPrefCES($user->getPref()->helmet_ces),$armor);
        $armor = $this->setEnchantmentNames($armor, false);
        $arm->setHelmet($armor->addEnchantment($unbreaking));
        $armor = VanillaItems::DIAMOND_CHESTPLATE();
        $armor->addEnchantment($protection);
        $this->applyAllEnchants($this->decryptPrefCES($user->getPref()->chestplate_ces),$armor);
        $armor = $this->setEnchantmentNames($armor, false);
        $arm->setChestplate($armor->addEnchantment($unbreaking));
        $armor = VanillaItems::DIAMOND_LEGGINGS();
        $armor->addEnchantment($protection);
        $this->applyAllEnchants($this->decryptPrefCES($user->getPref()->leggings_ces),$armor);
        $armor = $this->setEnchantmentNames($armor, false);
        $arm->setLeggings($armor->addEnchantment($unbreaking));
        $armor = VanillaItems::DIAMOND_BOOTS();
        $armor->addEnchantment($protection);
        $this->applyAllEnchants($this->decryptPrefCES($user->getPref()->boots_ces),$armor);
        $armor = $this->setEnchantmentNames($armor, false);
        $arm->setBoots($armor->addEnchantment($unbreaking));
    }

    public function setEnchantmentNames(Item $it, $name): Item
    {
        if ($name === "") $name = $it->getVanillaName();
        $i = ItemFactory::getInstance()->get($it->getId());
        if (!$i instanceof Durable || !$it instanceof Durable) return VanillaItems::AIR();
        $nwit = clone $i;
        $nwit->setDamage($it->getDamage());
        $nwit->setLore($it->getLore());
        $str = "";
        if ($it->hasCustomName()) {
            $str = strtok($it->getCustomName(), "\n");
        }
        if ($it->hasEnchantments() and $it->hasCustomName() and $name === false) {
            $nwit->setCustomName(TextFormat::RESET . TextFormat::RED . $str . "\n" . TextFormat::GREEN);
        }
        if ($it->hasEnchantments() and !$it->hasCustomName()) {
            $nwit->setCustomName(TextFormat::RESET . TextFormat::RED . $i->getName() . "\n" . TextFormat::GREEN);
        }
        if (!$it->hasEnchantments() and !$it->hasCustomName()) {
            return $nwit;
        }
        if (!$it->hasEnchantments() and $it->hasCustomName()) {
            $nwit->setCustomName(TextFormat::RESET . TextFormat::RED . $name . "\n" . TextFormat::GREEN);
            return $nwit;
        }
        if ($name !== false) {
            $nwit->setCustomName(TextFormat::RESET . TextFormat::RED . $name . "\n" . TextFormat::GREEN);
        }
        foreach ($it->getEnchantments() as $enchant) {
            if (BaseEnchantment::getEnchantmentId($enchant) < 100) {
                continue;
            }
            $enchantments = $this->pl->getEnchantments();
            if (isset($enchantments[BaseEnchantment::getEnchantmentId($enchant)])) {
                $rarity = $enchantments[BaseEnchantment::getEnchantmentId($enchant)][3];
                $nwit->setCustomName($nwit->getCustomName() . TextFormat::RESET . "{$this->getColorForEnchant($rarity)}" . $enchant->getType()->getName() . " " . $this->getStringLevel($enchant) . "\n");
                $nwit->setCustomName(str_replace("\n\n", "\n", $nwit->getCustomName()));
            }
        }

        foreach ($it->getEnchantments() as $ench)
            $nwit->addEnchantment(new EnchantmentInstance($ench->getType(), $ench->getLevel()));

        return $nwit;
    }

    /**
     * @param string $rarity
     * @return string
     */
    public function getColorForEnchant(string $rarity): string
    {
        return match (strtolower($rarity)) {
        "common" => '§7',
        "rare" => '§6',
        "legendary" => '§a',
        "exclusive" => '§b',
        default => '',
        };
    }

    /**
     * @param EnchantmentInstance $ench
     * @return string
     */
    public function getStringLevel(EnchantmentInstance $ench): string
    {
        $integer = $ench->getLevel();
        $table = array('M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1);
        $return = '';
        while ($integer > 0) {
            foreach ($table as $rom => $arb) {
                if ($integer >= $arb) {
                    $integer -= $arb;
                    $return .= $rom;
                    break;
                }
            }
        }
        return $return;
    }

    public function applyAllEnchants($enchIdList,$item): void
    {
        foreach ($enchIdList as $enchId){
            try{
                $enchantment = BaseEnchantment::getEnchantment($enchId);
                if($enchantment != null) {
                    $item->addEnchantment(new EnchantmentInstance($enchantment, 10));
                }
            } finally {
                //code no worky
            }
        }
    }

    /**
     * @param string $prefCeData
     * @return array
     */
    public function decryptPrefCES(string $prefCeData): array{
        $chars = str_split($prefCeData);
        $enchIdList = [];
        foreach ($chars as $char){
            if($char != ""){
                $enchIdList[] = (mb_ord($char) + 100);
            }
        }
        return $enchIdList;
    }

    /**
     * @param array $enchIdList
     * @return string
     */
    public function encryptPrefCES(array $enchIdList): string{
        $prefCeData = "";
        foreach ($enchIdList as $id){
            $prefCeData = $prefCeData.mb_chr(($id-100));
        }
        return $prefCeData;
    }

}