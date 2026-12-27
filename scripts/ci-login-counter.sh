#!/usr/bin/env bash
set -euo pipefail
wp_path="$1"
fixture="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)/tests/login-counter-wordpress.php"
export COM01_DIR="$(mktemp -d "$RUNNER_TEMP/com01.XXXXXX")"
run_phase() {
    COM01_PHASE="$1" wp --path="$wp_path" eval-file "$fixture"
}
run_phase setup
for phase in reserve release; do
    pids=()
    for id in $(seq 1 12); do
        COM01_PHASE="$phase" COM01_WORKER="$id" wp --path="$wp_path" eval-file "$fixture" > "$COM01_DIR/$phase-$id.log" 2>&1 &
        pids+=("$!")
    done
    deadline=$((SECONDS + 30))
    until [[ $(find "$COM01_DIR" -name "$phase-ready-*" | wc -l) -eq 12 ]]; do
        if (( SECONDS >= deadline )); then
            cat "$COM01_DIR/$phase-"*.log
            exit 1
        fi
        sleep 0.1
    done
    touch "$COM01_DIR/$phase-go"
    for pid in "${pids[@]}"; do
        wait "$pid" || { cat "$COM01_DIR/$phase-"*.log; exit 1; }
    done
    if [[ "$phase" == reserve ]]; then
        run_phase verify-reservations
    else
        run_phase verify-release
    fi
done
run_phase migrate
run_phase login
run_phase cloudflare
run_phase cloudflare-read
