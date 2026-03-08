<?php


namespace UHC\util\data_object;



final class PrefData extends JsonObject
{

    /** @var int */
    public int $ce_act_type = 2;

    /** @var bool */
    public bool $scoreboard_enabled = true;

    /** @var bool */
    public bool $capes_enabled = true;

    /** @var bool */
    public bool $welcome_msg = true;

    /** @var bool */
    public bool $night_mode = true;

    /** @var string */
    public string $helmet_ces = "";

    /** @var string */
    public string $chestplate_ces = "";

    /** @var string */
    public string $leggings_ces = "";

    /** @var string */
    public string $boots_ces = "";

    /** @var string */
    public string $sword_ces = "";

}