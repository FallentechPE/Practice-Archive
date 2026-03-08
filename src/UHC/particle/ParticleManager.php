<?php


namespace UHC\particle;


use Closure;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use UHC\Main;
use UHC\util\Queries;

class ParticleManager
{

    /** @var Main */
    public Main $pl;
    /** @var Particle[] */
    private array $particles = [];

    /**
     * Connector constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->pl = $plugin;
        $this->init();
    }

    public function init(): void
    {
        $this->particles["topkills"] = new Particle($this, new FloatingTextParticle(new Vector3(330, 134, 55), ''), "topkills");
        $this->particles["topdeaths"] = new Particle($this, new FloatingTextParticle(new Vector3(325, 133, 65), ''), "topdeaths");
        $this->particles["toplevel"] = new Particle($this, new FloatingTextParticle(new Vector3(326, 136, 75), ''), "toplevel");
        $this->particles["topelo"] = new Particle($this, new FloatingTextParticle(new Vector3(349, 134, 76), ''), "topelo");
        $this->particles["topweekly"] = new Particle($this, new FloatingTextParticle(new Vector3(334, 133, 33), ''), "topweekly");
        $this->particles["topmonthly"] = new Particle($this, new FloatingTextParticle(new Vector3(341, 133, 28), ''), "topmonthly");
        $this->particles["topplayed"] = new Particle($this, new FloatingTextParticle(new Vector3(349, 133, 21), ''), "topplayed");
        $this->particles["topduelwins"] = new Particle($this, new FloatingTextParticle(new Vector3(357, 133, 17), ''), "topduelwins");
    }

    public function getClosure(string $type): Closure
    {
        return match ($type) {
            "topelo" => function (Particle $particle, Player $p): void {
                $this->pl->getConnector()->executeSelect(Queries::STATS_TOP_ELO, [], function (array $rows) use ($particle, $p): void {
                    $particle->setTitle("§l§e======== Top Elo ========§r");
                    $text = "";
                    foreach ($rows as $id => $row) {
                        $no = $id + 1;
                        $text .= "\n§f$no. §a{$row['player']} §f- §e" . number_format($row["elo"]);
                    }
                    $particle->setText($text);
                    $particle->send($p);
                });
            },
            "topkills" => function (Particle $particle, Player $p): void {
                $this->pl->getConnector()->executeSelect(Queries::STATS_TOP_KILLS, [], function (array $rows) use ($particle, $p): void {
                    $particle->setTitle("§l§e======== Top Kills ========§r");
                    $text = "";
                    foreach ($rows as $id => $row) {
                        $no = $id + 1;
                        $text .= "\n§f$no. §a{$row['player']} §f- §e{$row["kills"]}";
                    }
                    $particle->setText($text);
                    $particle->send($p);
                });
            },
            "topdeaths" => function (Particle $particle, Player $p): void {
                $this->pl->getConnector()->executeSelect(Queries::STATS_TOP_DEATHS, [], function (array $rows) use ($particle, $p): void {
                    $particle->setTitle("§l§e======== Top Deaths ========§r");
                    $text = "";
                    foreach ($rows as $id => $row) {
                        $no = $id + 1;
                        $text .= "\n§f$no. §a{$row['player']} §f- §e{$row["deaths"]}";
                    }
                    $particle->setText($text);
                    $particle->send($p);
                });
            },
            "toplevel" => function (Particle $particle, Player $p): void {
                $this->pl->getConnector()->executeSelect(Queries::STATS_TOP_LEVEL, [], function (array $rows) use ($particle, $p): void {
                    $particle->setTitle("§l§e======== Top Level ========§r");
                    $text = "";
                    foreach ($rows as $id => $row) {
                        $no = $id + 1;
                        $text .= "\n§f$no. §a{$row['player']} §f- §e{$row["level"]}";
                    }
                    $particle->setText($text);
                    $particle->send($p);
                });
            },
            "topduelwins" => function (Particle $particle, Player $p): void {
                $this->pl->getConnector()->executeSelect(Queries::DUEL_TOP_WINNERS, [], function (array $rows) use ($particle, $p): void {
                    $particle->setTitle("§l§e======== Top Duel Wins ========§r");
                    $text = "";
                    foreach ($rows as $id => $row) {
                        $no = $id + 1;
                        $text .= "\n§f$no. §a{$row['player']} §f- §e{$row["won"]}";
                    }
                    $particle->setText($text);
                    $particle->send($p);
                });
            },
            "topweekly" => function (Particle $particle, Player $p) use ($type): void {
                $this->pl->getConnector()->executeSelect(Queries::LEADERBOARDS_TOP_WEEKLY, [], function (array $rows) use ($particle, $p): void {
                    $particle->setTitle("§l§e======== Top Weekly ========§r");
                    $text = "";
                    foreach ($rows as $id => $row) {
                        $no = $id + 1;
                        $text .= "\n§f$no. §a{$row['player']} §f- §e" . number_format($row['weekly']);
                    }
                    $text .= "\n§eResets in §d{$this->pl->getDaysLeft('weekly')}";
                    $particle->setText($text);
                    $particle->send($p);
                });
            },
            "topmonthly" => function (Particle $particle, Player $p) use ($type): void {
                $this->pl->getConnector()->executeSelect(Queries::LEADERBOARDS_TOP_MONTHLY, [], function (array $rows) use ($particle, $p): void {
                    $particle->setTitle("§l§e======== Top Monthly ========§r");
                    $text = "";
                    foreach ($rows as $id => $row) {
                        $no = $id + 1;
                        $text .= "\n§f$no. §a{$row['player']} §f- §e" . number_format($row['monthly']);
                    }
                    $text .= "\n§eResets in §d{$this->pl->getDaysLeft('monthly')}";
                    $particle->setText($text);
                    $particle->send($p);
                });
            },
            "topplayed" => function (Particle $particle, Player $p) use ($type): void {
                $this->pl->getConnector()->executeSelect(Queries::STATS_TOP_TIMEPLAYED, [], function (array $rows) use ($particle, $p): void {
                    $particle->setTitle("§l§e======== Top Time Played ========§r");
                    $text = "";
                    foreach ($rows as $id => $row) {
                        $no = $id + 1;
                        $text .= "\n§f$no. §a{$row['player']} §f- §e{$this->pl->getTimePlayed($row['seconds'], true)}";
                    }
                    $particle->setText($text);
                    $particle->send($p);
                });
            },
            default => function (Particle $particle, Player $p): void {
                $particle->update($p);
            },
        };
    }

    /**
     * @param Player $player
     * @param string $level
     */
    public function sendParticle(Player $player, string $level): void
    {
        foreach ($this->particles as $particle) {
            if ($particle->getWorld() === $level) {
                $particle->setInvisible(false);
                $particle->update($player);
            } else {
                $particle->setInvisible(true);
                $particle->send($player);
            }
        }
    }

}