<?php
declare(strict_types=1);
namespace SweepLine;

/** A resource guard, separate from a rejection of the measured road surface. */
final class BeamLidarLimit extends \RuntimeException
{
    public function __construct(string $message,public readonly string $reason,public readonly bool $splittable=false,public readonly bool $global=false)
    {parent::__construct($message);}
}
