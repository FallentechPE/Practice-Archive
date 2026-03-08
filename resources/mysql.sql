-- #!mysql
-- #{mg
-- #  {stats
-- #   {init
CREATE TABLE IF NOT EXISTS stats(
    player VARCHAR(50) NOT NULL,
    seltag INT SIGNED NOT NULL DEFAULT -1,
    seltitle INT SIGNED NOT NULL DEFAULT -1,
    tags VARCHAR
(
    1000
) NOT NULL DEFAULT '',
    titles VARCHAR
(
    1000
) NOT NULL DEFAULT '',
    kills INT UNSIGNED NOT NULL DEFAULT 0,
    deaths INT UNSIGNED NOT NULL DEFAULT 0,
    level INT UNSIGNED NOT NULL DEFAULT 1,
    points INT UNSIGNED NOT NULL DEFAULT 0,
    elo INT UNSIGNED NOT NULL DEFAULT 0,
    kstreak INT UNSIGNED NOT NULL DEFAULT 0,
    crate INT UNSIGNED NOT NULL DEFAULT 0,
    seconds INT UNSIGNED NOT NULL DEFAULT 0,
    pref JSON,
    PRIMARY KEY
(
    player
)
    );
-- #   }
-- #   {load
SELECT *
FROM stats;
-- #   }
-- #   {top
-- #    {level
SELECT * FROM stats ORDER BY level DESC LIMIT 10;
-- #    }
-- #    {elo
SELECT * FROM stats ORDER BY elo DESC LIMIT 10;
-- #    }
-- #    {kills
SELECT * FROM stats ORDER BY kills DESC LIMIT 10;
-- #    }
-- #    {deaths
SELECT * FROM stats ORDER BY deaths DESC LIMIT 10;
-- #    }
-- #    {timeplayed
SELECT * FROM stats ORDER BY seconds DESC LIMIT 10;
-- #    }
-- #   }
-- #   {update
-- #    :seltag int
-- #    :seltitle int
-- #    :tags string
-- #    :titles string
-- #    :kills int
-- #    :deaths int
-- #    :level int
-- #    :points int
-- #    :elo int
-- #    :kstreak int
-- #    :crate int
-- #    :seconds int
-- #    :name string
-- #    :pref string
UPDATE stats
SET seltag=:seltag,
    seltitle=:seltitle,
    tags=:tags,
    titles=:titles,
    kills=:kills,
    deaths=:deaths,
    level=:level,
    points=:points,
    elo=:elo,
    kstreak=:kstreak,
    crate=:crate,
    seconds=:seconds,
    pref=:pref
    WHERE player=:name;
-- #   }
-- #   {create
-- #    :name string
INSERT INTO stats (player)
VALUES (:name);
-- #   }
-- #  }
-- #  {duel
-- #   {init
CREATE TABLE IF NOT EXISTS duel(
    player VARCHAR(50) NOT NULL,
    won INT UNSIGNED NOT NULL DEFAULT 0,
    played INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY(player)
);
-- #   }
-- #   {load
SELECT *
FROM duel;
-- #   }
-- #   {top
-- #    {winners
SELECT * FROM duel ORDER BY won DESC LIMIT 10;
-- #    }
-- #   }
-- #   {update
-- #    :duelwon int
-- #    :duelplayed int
-- #    :name string
UPDATE duel
SET won=:duelwon,
    played=:duelplayed
WHERE player = :name;
-- #   }
-- #   {create
-- #    :name string
INSERT INTO duel (player)
VALUES (:name);
-- #   }
-- #  }
-- #  {leaderboards
-- #   {init
CREATE TABLE IF NOT EXISTS leaderboards(
    player VARCHAR(50) NOT NULL,
    weekly INT UNSIGNED NOT NULL DEFAULT 0,
    monthly INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY(player)
);
-- #   }
-- #   {load
SELECT *
FROM leaderboards;
-- #   }
-- #   {update
-- #    :weekly int
-- #    :monthly int
-- #    :name string
UPDATE leaderboards
SET weekly=:weekly,
    monthly=:monthly
WHERE player = :name;
-- #   }
-- #   {reset
-- #    {weekly
UPDATE leaderboards
SET weekly = 0;
-- #    }
-- #    {monthly
UPDATE leaderboards
SET monthly = 0;
-- #    }
-- #   }
-- #   {top
-- #    {weekly3
SELECT * FROM leaderboards ORDER BY weekly DESC LIMIT 3;
-- #    }
-- #    {monthly3
SELECT * FROM leaderboards ORDER BY monthly DESC LIMIT 3;
-- #    }
-- #    {weekly
SELECT * FROM leaderboards ORDER BY weekly DESC LIMIT 10;
-- #    }
-- #    {monthly
SELECT * FROM leaderboards ORDER BY monthly DESC LIMIT 10;
-- #    }
-- #   }
-- #   {create
-- #    :name string
INSERT INTO leaderboards (player)
VALUES (:name);
-- #   }
-- #  }
-- #}