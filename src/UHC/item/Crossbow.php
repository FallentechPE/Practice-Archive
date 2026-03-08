<?php


namespace UHC\item;


use pocketmine\entity\animation\Animation;
use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\entity\projectile\Projectile;
use pocketmine\event\entity\EntityShootBowEvent;
use pocketmine\event\entity\ProjectileLaunchEvent;
use pocketmine\item\Arrow;
use pocketmine\item\Item;
use pocketmine\item\ItemIdentifier;
use pocketmine\item\ItemUseResult;
use pocketmine\item\Tool;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\convert\ItemTranslator;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\types\ActorEvent;
use pocketmine\network\mcpe\protocol\types\LevelSoundEvent;
use pocketmine\player\Player;
use pocketmine\world\sound\Sound;

class Crossbow extends tool
{

    public function __construct(ItemIdentifier $identifier, string $name = "Unknown")
    {
        parent::__construct($identifier, $name);
    }

    public function onClickAir(Player $player, Vector3 $directionVector) : ItemUseResult{
        $arrow = VanillaItems::ARROW()
            ->setCount(1);
        $location = $player->getLocation();
        if(!$this->isCharged()){
            if($player->getInventory()->contains($arrow)) {
                $player->getWorld()->addSound($location, new CrossbowLoadingStartSound(/*$quickCharge > */ 0));
            }
        }
        return ItemUseResult::SUCCESS();
    }

    public function shoot(Player $player, Vector3 $directionVector) : ItemUseResult{
        $item = Item::nbtDeserialize($this->getNamedTag()->getCompoundTag("chargedItem"));
        $location = $player->getLocation();
        $this->setCharged(null);
        if($item instanceof Arrow){
            $entity = new TridentEntity(Location::fromObject($player->getDirectionVector()->multiply(1.3)->addVector($player->getPosition()->add(0, $player->getEyeHeight(), 0)), $player->getWorld(), ($location->yaw > 180 ? 360 : 0) - $location->yaw, -$location->pitch), $player, false);
            $entity->setMotion($directionVector);

            $ev = new EntityShootBowEvent($player, $this, $entity, 7);
            $ev->call();

            $entity = $ev->getProjectile();

            if($ev->isCancelled()){
                $entity->flagForDespawn();
                return ItemUseResult::FAIL();
            }

            $entity->setMotion($entity->getMotion()->multiply($ev->getForce()));

            if($entity instanceof Projectile){
                $projectileEv = new ProjectileLaunchEvent($entity);
                $projectileEv->call();
                if($projectileEv->isCancelled()){
                    $ev->getProjectile()->flagForDespawn();
                    return ItemUseResult::FAIL();
                }

                $ev->getProjectile()->spawnToAll();
                $location->getWorld()->addSound($location, new CrossbowShootSound());
            }else{
                $entity->spawnToAll();
            }
            if($player->isSurvival()){
                $this->applyDamage(1);
            }
        }
        return ItemUseResult::SUCCESS();
    }

    public function onReleaseUsing(Player $player) : ItemUseResult{
        $arrow = VanillaItems::ARROW()->setCount(1);
        if($player->isSurvival() && $player->getInventory()->contains($arrow)){
            $player->getInventory()->removeItem($arrow);
        }
        $this->setCharged($arrow);
        return ItemUseResult::SUCCESS();
    }

    public function isCharged():bool{
        return $this->getNamedTag()->getCompoundTag("chargedItem") !== null;
    }

    public function getMaxDurability(): int
    {
        return 255;
    }

    public function setCharged(?Item $item) : void{
        if($item === null){
            $this->getNamedTag()->removeTag("chargedItem");
        }else{
            $this->getNamedTag()->setTag("chargedItem", $item->nbtSerialize(-1));
        }
    }
}

final class CrossbowLoadingStartSound implements Sound{

    protected bool $quickCharge = false;

    public function __construct(bool $quickCharge = false){
        $this->quickCharge = $quickCharge;
    }

    public function encode(Vector3 $pos) : array{
        return [
            LevelSoundEventPacket::nonActorSound(
                $this->quickCharge ? LevelSoundEvent::CROSSBOW_QUICK_CHARGE_START : LevelSoundEvent::CROSSBOW_LOADING_START,
                $pos,
                false
            )
        ];
    }
}

final class CrossbowShootSound implements Sound{

    public function encode(Vector3 $pos) : array{
        return [
            LevelSoundEventPacket::nonActorSound(
                LevelSoundEvent::CROSSBOW_SHOOT,
                $pos,
                false
            )
        ];
    }
}

final class EntityShootCrossbowEvent extends EntityShootBowEvent{
}

final class loadCrossbowAnimation implements Animation
{

    /** @var Human */
    private $human;
    /** @var Item */
    private $item;

    public function __construct(Human $human, Item $item)
    {
        $this->human = $human;
        $this->item = $item;
    }

    public function encode(): array
    {
        [$netId, $netData] = ItemTranslator::getInstance()->toNetworkId($this->item->getId(), $this->item->getMeta());
        return [
            ActorEventPacket::create($this->human->getId(), ActorEvent::CHARGED_CROSSBOW, ($netId << 16) | $netData)
        ];
    }
}