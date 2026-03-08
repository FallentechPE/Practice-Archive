<?php


namespace UHC;


use pocketmine\player\Player;

class Title
{

    /** @var Main */
    public Main $pl;
    /** @var array */
    public array $titles = [];

    /**
     * Title constructor.
     * @param Main $plugin
     */
    public function __construct(Main $plugin)
    {
        $this->pl = $plugin;
        $this->setTitles();
    }

    public function setTitles(): void
    {
        $this->titles = [
            0 => ["count" => 1, "goal" => "Complete the Spawn Parkour", "title" => "§9Leaping Frog"],
            1 => ["count" => 1, "goal" => "Kill 3 Players in 15 seconds", "title" => "§6FastFingers"],
            2 => ["count" => 1, "goal" => "Kill 5 Players in 15 seconds", "title" => "§aGunSlinger"],
            3 => ["count" => 50, "goal" => "Win 50 Duel Matches", "title" => "§aContender"],
            4 => ["count" => 100, "goal" => "Win 100 Duel Matches", "title" => "§bDuel Master"],
            5 => ["count" => 25, "goal" => "Lose 25 times", "title" => "§9Me Noob"],
            6 => ["count" => 50, "goal" => "Lose 50 times", "title" => "§c#ISuck"],
            7 => ["count" => 50, "goal" => "Kill 50 Players", "title" => "§bGG"],
            8 => ["count" => 100, "goal" => "Kill 100 Players", "title" => "§aCant touch this"],
            9 => ["count" => 150, "goal" => "Kill 150 Players", "title" => "§cLife Wrecker"],
            10 => ["count" => 250, "goal" => "Kill 250 Players", "title" => "§bBlood Hound"],
            11 => ["count" => 1, "goal" => "Place in the Top 3 of the Top Points Leaderboard [week]", "title" => "§bHard§cCore"],
            12 => ["count" => 1, "goal" => "Place in the Top 3 of the Top Points Leaderboard [month]", "title" => "§bI§eGot§aBig§6Guns"],
            13 => ["count" => 3, "goal" => "Place in the Top 3 of the Top Points Leaderboard [week] three times", "title" => "§bAss§cass§6inator"],
            14 => ["count" => 3, "goal" => "Place in the Top 3 of the Top Points Leaderboard [month] three times", "title" => "§bLevel§6100§cBoss"],
        ];
    }

    /**
     * @param Player $player
     * @param int $title
     * @return bool
     */
    public function isCompleted(Player $player, int $title): bool
    {
        $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
        $titles = $user->getTitles();
        if (!isset($titles[$title])) return false;
        if ($titles[$title] >= $this->titles[$title]["count"]) return true;
        return false;
    }

    /**
     * @param Player $player
     * @param int $title
     * @return int
     */
    public function progress(Player $player, int $title): int
    {
        $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
        $titles = $user->getTitles();
        if (!isset($titles[$title])) return 0;
        return $titles[$title];
    }

    /**
     * @param string $titlesstr
     * @return array
     */
    public static function explodeTitle(string $titlesstr): array
    {
        $parts = explode(",", $titlesstr); // 0=>1,1=>2 ... title number => count
        $titles = [];
        foreach ($parts as $dat) {
            if ($dat != "") {
                $part = explode("=>", $dat);
                $titles[$part[0]] = $part[1];
            }
        }
        return $titles;
    }

    /**
     * @param array $titles
     * @return string
     */
    public static function implodeTitle(array $titles): string
    {
        $titlesstr = "";
        if (!empty($titles)) {
            foreach ($titles as $key => $count) {
                $titlesstr .= $key . "=>" . $count . ",";
            }
            $titlesstr = substr($titlesstr, 0, -1);
        }
        return $titlesstr;
    }

    /**
     * @param string $name
     * @param int $title
     * @param int $count
     * @return bool
     */
    public function add(string $name, int $title, int $count = 1): bool
    {
        if (($user = $this->pl->getUserManager()->getUser($name)) === null) return false;
        $titles = $user->getTitles();
        if (!isset($titles[$title])) $titles[$title] = $count;
        else {
            if ($titles[$title] < $this->titles[$title]["count"]) $titles[$title] += $count;
        }
        if ($this->titles[$title]["count"] == $titles[$title]) {
            if ($user->isOnline()) $this->pl->sendMessage($user->getPlayer(), "§aYou have achieved §b{$this->titles[$title]["title"]} §atitle! §eUse /titles to equip it!");
            ++$titles[$title];
            $user->setTitles($titles);
            $user->updateStats();
            return true;
        } else {
            $user->setTitles($titles);
            $user->updateStats();
            return false;
        }
    }

    /**
     * @param Player $player
     * @param int $title
     * @param int $count
     */
    public function remove(Player $player, int $title, int $count = 1): void
    {
        $user = $this->pl->getUserManager()->getOnlineUser($player->getName());
        $titles = $user->getTitles();
        if (isset($titles[$title])) {
            if ($titles[$title] > 0) $titles[$title] -= $count;
        }
        $user->setTitles($titles);
    }

}