<?php


namespace Gandalf;


use Gandalf\command\hunt\Alias;
use Gandalf\command\hunt\CmdSearch;
use Gandalf\command\hunt\DefSkin;
use Gandalf\command\hunt\FlySearch;
use Gandalf\command\hunt\Freeze;
use Gandalf\command\hunt\SeeEffects;
use Gandalf\command\hunt\SeeEnch;
use Gandalf\command\hunt\SeeItem;
use Gandalf\command\LastSeen;
use Gandalf\command\Locate;
use Gandalf\command\offense\Offense;
use Gandalf\command\Permissions;
use Gandalf\command\warn\WarnSearch;
use jojoe77777\FormAPI\ModalForm;
use jojoe77777\FormAPI\SimpleForm;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;

class FormFunctions{

	private Main $plugin;

	public function __construct(Main $plugin){
		$this->plugin = $plugin;
	}

	public function sendResultForm(Player $player, string $msg, string $funcName, array $args = []) : void{
		$this->sendModalForm($player, "§6Result", $msg, ["§2Go back", "§cExit"], function(Player $player, ?bool $data) use ($funcName, $args){
			if($data !== null){
				if($data){
					assert(method_exists($this, $funcName));
					array_unshift($args, $player);
					call_user_func_array([$this, $funcName], $args);
				}
			}
		});
	}

	public function sendModalForm(Player $player, string $title, string $content, array $buttons, callable $func) : void{
		$form = new ModalForm($func);
		$form->setTitle($title);
		$form->setContent($content);
		$form->setButton1($buttons[0]);
		$form->setButton2($buttons[1]);
		$player->sendForm($form);
	}

	public function sendPlayerInfo(Player $player, string $tagged) : void{
		$modoptions = [
			"Alias" => Alias::CMD_NAME,
			"Offenses" => Offense::CMD_NAME,
			"Warnings" => WarnSearch::CMD_NAME,
			"Profile" => "profile",
			"Freeze" => Freeze::CMD_NAME,
			"Cmd Search" => CmdSearch::CMD_NAME,
			"Fly Search" => FlySearch::CMD_NAME,
			"Def Skin" => DefSkin::CMD_NAME,
			"See Item" => SeeItem::CMD_NAME,
			"See Effects" => SeeEffects::CMD_NAME,
			"See Enchants" => SeeEnch::CMD_NAME,
			"Last Seen" => LastSeen::CMD_NAME,
			"Locate" => Locate::CMD_NAME,
		];
		$buttons = [];
		foreach($modoptions as $display => $cmdlabel){
			if(!$this->plugin->getFunctions()->permissionCheck($player, Permissions::getPermission($cmdlabel), false, false)){
				continue;
			}
			$buttons[] = $display;
		}
		$func = function(Player $player, ?int $data) use ($buttons, $modoptions, $tagged) : void{
			if($data !== null && isset($buttons[$data])){
				if(isset($modoptions[$buttons[$data]])){
					$func = $this->plugin->getFunctions();
					switch($modoptions[$buttons[$data]]){
						case Alias::CMD_NAME:
							$func->sendAsyncAlias($player, $tagged);
							break;
						case Freeze::CMD_NAME:
							$func->freezePlayer($player, $tagged, $player->getName());
							break;
						case CmdSearch::CMD_NAME:
							$func->cmdSearch($player, $tagged);
							break;
						case FlySearch::CMD_NAME:
							$func->flySearch($player, $tagged);
							break;
						case DefSkin::CMD_NAME:
							$func->forceDefaultSkin($player, $tagged, $player->getName());
							break;
						case SeeEffects::CMD_NAME:
							$func->seeEffects($player, $tagged);
							break;
						case SeeItem::CMD_NAME:
							$func->seeItem($player, $tagged);
							break;
						case SeeEnch::CMD_NAME:
							$func->seeEnchants($player, $tagged);
							break;
						case Offense::CMD_NAME:
							Offense::sendOffenses($player, $tagged);
							break;
						case WarnSearch::CMD_NAME:
							$func->sendWarns($player, $tagged);
							break;
						case LastSeen::CMD_NAME:
							$func->sendLastSeen($player, $tagged);
							break;
						case Locate::CMD_NAME:
							$func->sendLocateData($player, $tagged);
							break;
						case "profile":
							if($this->plugin->islobby){
								$player->sendMessage("Not for lobby!");
								break;
							}
							if(($core = $this->plugin->getCore()) instanceof Plugin){
								$core->getFormFunctions()->sendProfileView($player, $tagged);
							}
							break;
						default:
							$player->sendMessage("Not implemented yet!");
							break;
					}
				}
			}
		};
		$this->sendSimpleForm($player, "§aGlasses", "§e{$tagged}§f's Info", $buttons, $func);
	}

	public function sendSimpleForm(Player $player, string $title, string $content, array $buttons, callable $func) : void{
		$form = new SimpleForm($func);
		$form->setTitle($title);
		$form->setContent($content);
		foreach($buttons as $btn) $form->addButton($btn);
		$player->sendForm($form);
	}

}