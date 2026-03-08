<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\entity\Location;
use pocketmine\lang\KnownTranslationFactory;
use pocketmine\player\Player;
use pocketmine\utils\AssumptionFailedError;
use pocketmine\utils\TextFormat;
use pocketmine\world\World;

class Teleport extends BaseCommand {

	public const CMD_NAME = "tp";

	public const MAX_COORD = 30000000;
	public const MIN_COORD = -30000000;

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Teleport PMMP", "", true, ["teleport"]);
	}

	private function findPlayer(CommandSender $sender, string $playerName): ?Player {
		$subject = $sender->getServer()->getPlayerByPrefix($playerName);
		if ($subject === null) {
			$sender->sendMessage(TextFormat::RED . "Can't find player " . $playerName);
			return null;
		}
		return $subject;
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): void {
		if (!$sender instanceof Player) {
			$this->sendMessage($sender, "§4[Error]§c Run command in game!");
			return;
		}
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME), true) and !isset($this->pl->edit[$sender->getName()])) return;

		$subjectName = match (count($args)) {
			1, 3, 5 => null,
			2, 4, 6 => array_shift($args),
			default => throw new InvalidCommandSyntaxException(),
		};
		$subject = $this->fetchPermittedPlayerTarget($sender, $subjectName);
		if ($subject === null) {
			return;
		}

		switch (count($args)) {
			case 1:
				$targetPlayer = $this->findPlayer($sender, $args[0]);
				if ($targetPlayer === null) {
					return;
				}

				$subject->teleport($targetPlayer->getLocation());
				Command::broadcastCommandMessage($sender, KnownTranslationFactory::commands_tp_success($subject->getName(), $targetPlayer->getName()));

				return;
			case 3:
			case 5:
				$base = $subject->getLocation();
				if (count($args) === 5) {
					$yaw = (float)$args[3];
					$pitch = (float)$args[4];
				} else {
					$yaw = $base->yaw;
					$pitch = $base->pitch;
				}

				$x = $this->getRelativeDouble($base->x, $sender, $args[0]);
				$y = $this->getRelativeDouble($base->y, $sender, $args[1], World::Y_MIN, World::Y_MAX);
				$z = $this->getRelativeDouble($base->z, $sender, $args[2]);
				$targetLocation = new Location($x, $y, $z, $base->getWorld(), $yaw, $pitch);

				$subject->teleport($targetLocation);
				Command::broadcastCommandMessage($sender, KnownTranslationFactory::commands_tp_success_coordinates(
					$subject->getName(),
					(string)round($targetLocation->x, 2),
					(string)round($targetLocation->y, 2),
					(string)round($targetLocation->z, 2)
				));
				return;
			default:
				throw new AssumptionFailedError("This branch should be unreachable (for now)");
		}
	}

	protected function fetchPermittedPlayerTarget(CommandSender $sender, ?string $target): ?Player {
		if ($target !== null) {
			$player = $sender->getServer()->getPlayerByPrefix($target);
		} elseif ($sender instanceof Player) {
			$player = $sender;
		} else {
			throw new InvalidCommandSyntaxException();
		}

		if ($player === null) {
			$sender->sendMessage(KnownTranslationFactory::commands_generic_player_notFound()->prefix(TextFormat::RED));
			return null;
		}

		return $player;
	}

	protected function getRelativeDouble(float $original, CommandSender $sender, string $input, float $min = self::MIN_COORD, float $max = self::MAX_COORD): float {
		if ($input[0] === "~") {
			$value = $this->getDouble($sender, substr($input, 1));

			return $original + $value;
		}

		return $this->getDouble($sender, $input, $min, $max);
	}

	protected function getDouble(CommandSender $sender, string $value, float $min = self::MIN_COORD, float $max = self::MAX_COORD): float {
		$i = (double)$value;

		if ($i < $min) {
			$i = $min;
		} elseif ($i > $max) {
			$i = $max;
		}

		return $i;
	}

}