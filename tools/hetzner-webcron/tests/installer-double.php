<?php
namespace Joomla\CMS;
final class Factory {
    public static function getContainer(): object {
        return new class { public function get(string $name): object { return new \stdClass(); } };
    }
    public static function getApplication(): object {
        return new class { public function enqueueMessage(string $message, string $level): void {
            $GLOBALS['installer_errors']=($GLOBALS['installer_errors']??0)+1;
        } };
    }
}
