<?php


namespace UHC\command;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\permission\Permission;
use pocketmine\permission\PermissionManager;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginOwned;
use pocketmine\utils\TextFormat;
use UHC\Main;
use UHC\UI\FormFunctions;
use UHC\user\UserManager;

abstract class BaseCommand extends Command implements PluginOwned
{

    /** @var Main */
    public Main $plugin, $pl;
    /** @var UserManager */
    public UserManager $um;
    /** @var FormFunctions */
    public FormFunctions $formFunc;

    /**
     * @param Main $plugin
     * @param string $name
     * @param string $description
     * @param string $usageMessage
     * @param array $aliases
     * @param string $permission
     */
    public function __construct(Main $plugin, string $name, string $description = "", string $usageMessage = "", array $aliases = [], string $permission = "")
    {
        parent::__construct($name, $description, $usageMessage, $aliases);
        $this->pl = $plugin;
        $this->plugin = $plugin;
        $this->formFunc = $plugin->getFormFunctions();
        $this->um = $plugin->getUserManager();

        if ($permission === "") $permission = "core.hide";
        if (PermissionManager::getInstance()->getPermission($permission) === null) PermissionManager::getInstance()->addPermission(new Permission($permission));
        $this->setPermission($permission);
    }

    public function getOwningPlugin(): Plugin
    {
        return $this->getPlugin();
    }

    /**
     * @return string
     */
    public function getUsage(): string
    {
        return "/" . parent::getName() . " " . parent::getUsage();
    }

    /**
     * @return Plugin
     */
    public function getPlugin(): Plugin
    {
        return $this->pl->getServer()->getPluginManager()->getPlugin("Skyblock-Core");
    }

    /**
     * @param CommandSender $sender
     * @param string $alias
     * @param bool $isConsole
     */
    public function sendUsage(CommandSender $sender, string $alias, bool $isConsole = false): void
    {
        $message = TextFormat::GOLD . "Usage: " . TextFormat::GRAY . "/$alias ";
        if (!$sender instanceof Player) {
            if (!$isConsole) {
                $message = TextFormat::RED . "[Error] Please run this command in-game";
            } else {
                $message .= str_replace("[player]", "<player>", parent::getUsage());
            }
        } else {
            $message .= parent::getUsage();
        }
        $this->sendMessage($sender, $message);
    }

    /**
     * @param CommandSender $sender
     * @param string $message
     */
    public function sendMessage(CommandSender $sender, string $message)
    {
        $sender->sendMessage(Main::PREFIX . "§6" . $message);
    }

}