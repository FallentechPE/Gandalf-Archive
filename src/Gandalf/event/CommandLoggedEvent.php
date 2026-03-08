<?php

namespace Gandalf\event;

use pocketmine\event\Event;

class CommandLoggedEvent extends Event {

	private string $player;
	private string $command;
	private string $message;
	private string $extra;

	public function __construct(string $player, string $command, string $message, string $extra) {
		$this->player = $player;
		$this->command = $command;
		$this->message = $message;
		$this->extra = $extra;
	}

	public function getPlayer(): string {
		return $this->player;
	}

	public function getCommand(): string {
		return $this->command;
	}

	public function getMessage(): string {
		return $this->message;
	}

	public function getExtra(): string {
		return $this->extra;
	}
}