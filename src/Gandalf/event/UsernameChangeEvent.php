<?php


namespace Gandalf\event;

use pocketmine\event\Event;

class UsernameChangeEvent extends Event {

	private string $newname;
	private string $oldname;
	private string $xuid;

	public function __construct(string $oldname, string $newname, string $xuid) {
		$this->oldname = $oldname;
		$this->newname = $newname;
		$this->xuid = $xuid;
	}

	public function getNewName(): string {
		return $this->newname;
	}

	public function getOldName(): string {
		return $this->oldname;
	}

	public function getXuid(): string {
		return $this->xuid;
	}

}