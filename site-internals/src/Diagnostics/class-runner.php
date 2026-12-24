<?php
/**
 * Runner definitions.
 *
 * @package SiteInternals
 */

namespace UIBMS\WPInternals\Diagnostics;

if (!defined( 'ABSPATH' )) {
    exit;
}

/**
 * Runner class.
 */
final class Runner
{
    const MAX_CHECKS = 8;
    const MAX_MS = 500;
    const MAX_QUERIES = 20;
    const MAX_MEMORY_BYTES = 1048576;

    // Only the explicit integrity group may use the extended, single-check budget.
    const INTEGRITY_MAX_MS = 4000;
    const INTEGRITY_MAX_MEMORY_BYTES = 8388608;

    /**
     * Execute.
     *
     * @param Registry $registry Registry.
     * @param array    $ids Ids.
     * @param callable $query_count Query count.
     * @param bool     $integrity Integrity.
     * @param bool     $health_network Health network.
     * @throws \InvalidArgumentException On failure.
     * @throws \UnexpectedValueException On failure.
     * @return array
     */
    public static function execute(Registry $registry, array $ids, callable $query_count, bool $integrity = false, bool $health_network = false): array
    {
        if ($integrity && array('core.integrity') !== $ids) {
            throw new \InvalidArgumentException( 'Extended budget is only for the explicit integrity check' );
        }
        if ($health_network && ($integrity || count( $ids ) !== 1 || !in_array( $ids[0], array('health.rest_availability', 'health.loopback_requests', 'health.dotorg_communication'), true ))) {
            throw new \InvalidArgumentException( 'Extended budget is only for a single explicit native network check' );
        }
        $checks = $registry->select( $ids );
        $extended = $integrity || $health_network;
        $max_ms = $extended ? self::INTEGRITY_MAX_MS : self::MAX_MS;
        $max_memory = $extended ? self::INTEGRITY_MAX_MEMORY_BYTES : self::MAX_MEMORY_BYTES;
        $started = hrtime( true );
        $queries = (int) $query_count();
        $memory = memory_get_usage();
        $results = array();
        $over_budget = static function () use ($started, $queries, $memory, $query_count, $max_ms, $max_memory): bool {
            return (hrtime( true ) - $started) / 1000000 >= $max_ms
                || (int) $query_count() - $queries >= self::MAX_QUERIES
                || memory_get_usage() - $memory >= $max_memory;
        };
        foreach ($checks as $id => $check) {
            if ($over_budget()) {
                $results[] = self::unavailable( $id, 'not_verified', 'budget_exhausted' );
                continue;
            }
            try {
                if (!$check->available()) {
                    $finding = self::unavailable( $id, 'restricted', 'prerequisite_unavailable' );
                } else {
                    $finding = $check->run();
                    if ($finding->data()['check_id'] !== $id) {
                        throw new \UnexpectedValueException( 'Check identity mismatch' );
                    }
                }
            } catch (\Throwable $error) {
                // Do not store exception messages, traces, SQL or host details.
                $finding = self::unavailable( $id, 'not_verified', 'check_failed' );
            }
            $results[] = $over_budget() ? self::unavailable( $id, 'not_verified', 'budget_exhausted' ) : $finding;
        }
        return $results;
    }

    /**
     * Unavailable.
     *
     * @param string $id Id.
     * @param string $status Status.
     * @param string $code Code.
     * @return Finding
     */
    private static function unavailable(string $id, string $status, string $code): Finding
    {
        return new Finding( $id, $status, $code, 'engine', 'site', 'unknown', array() );
    }
}
