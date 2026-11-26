<?php
namespace Joomla\Component\CopyMyPage\Administrator\Service;
final class PaymentSchema {
    public function __construct(object $database) {}
    public function ensure(): void { $GLOBALS['installer_schema_checks']=($GLOBALS['installer_schema_checks']??0)+1; }
}
