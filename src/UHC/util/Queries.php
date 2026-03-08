<?php


namespace UHC\util;


interface Queries
{

    public const STATS_INIT = "mg.stats.init";
    public const DUEL_INIT = "mg.duel.init";
    public const LEADERBOARDS_INIT = "mg.leaderboards.init";

    public const STATS_CREATE = "mg.stats.create";
    public const DUEL_CREATE = "mg.duel.create";
    public const LEADERBOARDS_CREATE = "mg.leaderboards.create";

    public const STATS_LOAD = "mg.stats.load";
    public const DUEL_LOAD = "mg.duel.load";
    public const LEADERBOARDS_LOAD = "mg.leaderboards.load";

    public const STATS_UPDATE = "mg.stats.update";
    public const DUEL_UPDATE = "mg.duel.update";
    public const LEADERBOARDS_UPDATE = "mg.leaderboards.update";

    public const LEADERBOARDS_TOP_WEEKLY = "mg.leaderboards.top.weekly";
    public const LEADERBOARDS_TOP_MONTHLY = "mg.leaderboards.top.monthly";
    public const LEADERBOARDS_TOP_3_WEEKLY = "mg.leaderboards.top.weekly3";
    public const LEADERBOARDS_TOP_3_MONTHLY = "mg.leaderboards.top.monthly3";

    public const STATS_TOP_ELO = "mg.stats.top.elo";
    public const STATS_TOP_KILLS = "mg.stats.top.kills";
    public const STATS_TOP_DEATHS = "mg.stats.top.deaths";
    public const STATS_TOP_LEVEL = "mg.stats.top.level";
    public const STATS_TOP_TIMEPLAYED = "mg.stats.top.timeplayed";

    public const DUEL_TOP_WINNERS = "mg.duel.top.winners";

}