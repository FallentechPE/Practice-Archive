<?php

namespace UHC\user;

use pocketmine\player\Player;
use pocketmine\utils\TextFormat;
use UHC\Main;
use UHC\util\Queries;

class UserManager
{

    /** @var Main $pl */
    private Main $pl;
    /** @var User[] */
    private array $users = [];

    /**
     * UserManager constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->pl = $plugin;
        $this->loadAll();
    }

    public function loadAll(): void
    {
        $this->pl->getConnector()->executeSelect(Queries::STATS_LOAD, [], function (array $rows): void {
            foreach ($rows as $row) {
                $name = strtolower($row['player']);
                $user = $this->users[$name] = new User($name);
                $user->setStats($row);
            }
            $this->pl->getLogger()->info("Loaded " . count($rows) . " users");
        });
        $this->pl->getConnector()->waitAll();
        $this->pl->getConnector()->executeSelect(Queries::DUEL_LOAD, [], function (array $rows): void {
            foreach ($rows as $row) {
                $name = strtolower($row['player']);
                if (isset($this->users[$name])) {
                    $this->users[$name]->setDuelStats($row);
                }
            }
        });
        $this->pl->getConnector()->executeSelect(Queries::LEADERBOARDS_LOAD, [], function (array $rows): void {
            foreach ($rows as $row) {
                $name = strtolower($row['player']);
                if (isset($this->users[$name])) {
                    $this->users[$name]->setLeaderboardStats($row);
                }
            }
        });
        $this->pl->getConnector()->waitAll();
    }

    /**
     * @param Player $player
     */
    public function setUserOnline(Player $player): void
    {
        if (($user = $this->getUser($player->getName())) === null) {
            $this->pl->getLogger()->info(TextFormat::YELLOW . "Account of `{$player->getName()}` not found! Creating new account...");
            $user = $this->createPlayer($player);
        }
        $user->setOnline();
    }

    /**
     * @param Player $player
     */
    public function setUserOffline(Player $player): void
    {
        if (($user = $this->getOnlineUser($player->getName())) !== null) {
            $user->setOffline();
        }
    }

    /**
     * @param Player $player
     * @return User
     */
    public function createPlayer(Player $player): User
    {
        $this->pl->getConnector()->executeGeneric(Queries::STATS_CREATE, ["name" => $player->getName()]);
        $this->pl->getConnector()->executeGeneric(Queries::DUEL_CREATE, ["name" => $player->getName()]);
        $this->pl->getConnector()->executeGeneric(Queries::LEADERBOARDS_CREATE, ["name" => $player->getName()]);
        return $this->users[strtolower($player->getName())] = new User($player->getName());
    }

    /**
     * Returns User if online or null
     * @param string $name
     * @return User|null
     */
    public function getOnlineUser(string $name): ?User
    {
        $name = strtolower($name);
        if (isset($this->users[$name])) {
            if ($this->users[$name]->isOnline()) {
                return $this->users[$name];
            }
        }
        return null;
    }

    /**
     * Returns if User is set (online or offline both)
     * @param $id
     * @return User|null
     */
    public function getUser($id): ?User
    {
        $name = strtolower($id);
        if (isset($this->users[$name])) {
            return $this->users[$name];
        }
        return null;
    }

}