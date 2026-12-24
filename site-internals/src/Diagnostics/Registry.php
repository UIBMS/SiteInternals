<?php
namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
    exit;
}

final class Registry
{
    const MAX_REGISTERED = 64;
    private $checks = array();

    public function add(Check $check): void
    {
        $id = $check->id();
        if (!Finding::validIdentifier( $id ) || isset( $this->checks[$id] ) || count( $this->checks ) >= self::MAX_REGISTERED) {
            throw new \InvalidArgumentException( 'Invalid, duplicate or excessive check registration' );
        }
        $this->checks[$id] = $check;
    }

    public function select(array $ids): array
    {
        if (!$ids || count( $ids ) > Runner::MAX_CHECKS) {
            throw new \InvalidArgumentException( 'Invalid check selection size' );
        }
        $result = array();
        foreach ($ids as $id) {
            if (!is_string( $id ) || !isset( $this->checks[$id] ) || isset( $result[$id] )) {
                throw new \InvalidArgumentException( 'Unknown or duplicate check selection' );
            }
            $result[$id] = $this->checks[$id];
        }
        return $result;
    }
}
