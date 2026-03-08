<?php


namespace UHC\util;


use InvalidArgumentException;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\item\LegacyStringToItemParser;
use pocketmine\item\LegacyStringToItemParserException;
use pocketmine\item\StringToItemParser;

final class Utils
{

    /**
     * @param string $path
     * @return string
     */
    public static function getCapeData(string $path): string
    {
        $image = imagecreatefrompng($path); // with .png
        $data = '';
        for ($y = 0, $height = imagesy($image); $y < $height; $y++) {
            for ($x = 0, $width = imagesx($image); $x < $width; $x++) {
                $color = imagecolorat($image, $x, $y);
                $data .= pack("c", ($color >> 16) & 0xFF)
                    . pack("c", ($color >> 8) & 0xFF)
                    . pack("c", $color & 0xFF)
                    . pack("c", 255 - (($color & 0x7F000000) >> 23));
            }
        }
        imagedestroy($image);
        return $data;
    }

    /**
     * @param int $id
     * @return string
     */
    public static function getOS(int $id): string
    {
        //var_dump($id);
        return match ($id) {
            1 => "Android",
            2 => "IOS",
            3 => "OSX",
            4 => "Amazon",
            5 => "GearVR",
            6 => "HoloLens",
            7 => "Win10",
            8 => "Win32",
            9 => "Dedicated",
            10 => "TVOS",
            11 => "PS4",
            12 => "Nintendo",
            13 => "XBOX",
            14 => "WinPhone",
            default => "N/A",
        };
    }

    /**
     * @param string $item
     * @return Item|null
     */
    public static function getItemFromArg(string $item): ?Item
    {
        if (str_contains($item, ":")) {
            $v = explode(":", $item);
            $item = $v[0];
            $damage = $v[1];
        } else {
            $damage = 0;
        }

        if (!is_numeric($damage)) return null;
        if (!is_numeric($item)) {
            try {
                $item = StringToItemParser::getInstance()->parse($item) ?? LegacyStringToItemParser::getInstance()->parse($item);
            } catch (LegacyStringToItemParserException) {
                return null;
            }
        } else {
            try {
                $item = ItemFactory::getInstance()->get($item, $damage);
            } catch (InvalidArgumentException) {
                return null;
            }
        }

        return $item;
    }

}