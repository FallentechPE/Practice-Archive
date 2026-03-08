<?php


namespace UHC\particle;

use Closure;
use pocketmine\player\Player;
use pocketmine\world\World;
use UHC\Main;

class Particle
{

    /** @var FloatingTextParticle $particle */
    private FloatingTextParticle $particle;
    /** @var string */
    private string $type;
    /** @var Closure */
    private Closure $update;
    /** @var string */
    private string $world;

    /**
     * Particle constructor.
     * @param ParticleManager $manager
     * @param FloatingTextParticle $particle
     * @param string $type
     * @param string $world
     */
    public function __construct(ParticleManager $manager, FloatingTextParticle $particle, string $type, string $world = 'lobby')
    {
        $this->particle = $particle;
        $this->type = $type;
        $this->world = $world;
        $this->update = $manager->getClosure($type);
    }

    public function setTitle(string $title = ''): void
    {
        $this->particle->setTitle($title);
    }

    public function setText(string $text = ''): void
    {
        $this->particle->setText($text);
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setInvisible(bool $val): void
    {
        $this->particle->setInvisible($val);
    }

    /**
     * @return string
     */
    public function getWorld(): string
    {
        return $this->world;
    }

    /**
     * @param Player $player
     */
    public function update(Player $player): void
    {
        $closure = $this->update;
        $closure($this, $player);
    }

    /**
     * @param Player $player
     */
    public function send(Player $player): void
    {
        $this->getLevel()->addParticle($this->particle->getPos(), $this->particle, [$player]);
    }

    public function getLevel(): ?World
    {
        return Main::getInstance()->getServer()->getWorldManager()->getWorldByName($this->world);
    }

}