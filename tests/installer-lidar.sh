#!/usr/bin/env bash
# Run the real project hook with local stubs; never install host packages or use pip.
set -Eeuo pipefail
project_dir="$(CDPATH='' cd -- "$(dirname -- "$0")/.." && pwd)"
eval "$(sed -n '/^project_install_lidar() {/,/^}/p' "$project_dir/setup.sh" | tr -d '\r')"
task_dir="$(mktemp -d)"; task_dir="$(cd "$task_dir" && pwd)"
cleanup() {
    # The resolved, newly allocated test directory is the only recursive target.
    [[ -n "$task_dir" && "$task_dir" != / && -d "$task_dir" && -f "$task_dir/.test-owned" ]] || return
    rm -rf -- "$task_dir"
}
touch "$task_dir/.test-owned"; trap cleanup EXIT
die() { printf 'Refused: %s\n' "$*" >&2; exit 1; }
APP_DIR="$task_dir/app";mkdir -p "$APP_DIR/vendor" "$APP_DIR/bin" "$APP_DIR/config"
mode=native; venv_calls=0
python3() {
    if [[ "${2:-}" == --probe ]]; then [[ "$mode" == native ]]; return; fi
    [[ "$1" == -m && "$2" == venv ]] || return 1
    venv_calls=$((venv_calls+1));local target="${@: -1}"
    mkdir -p "$target/bin";touch "$target/pyvenv.cfg"
    cat > "$target/bin/python" <<'PYTHON'
#!/usr/bin/env bash
set -eu
if [[ "${1:-}" == -m && "${2:-}" == pip ]]; then
    printf 'pip\n' >> "$LIDAR_TEST_LOG"
elif [[ "${2:-}" == --probe ]]; then
    printf 'LAS/LAZ decoder ready\n'
else exit 1;fi
PYTHON
    chmod +x "$target/bin/python"
}
export LIDAR_TEST_LOG="$task_dir/pip.log"
project_install_lidar;project_install_lidar
[[ "$venv_calls" == 0 && ! -f "$LIDAR_TEST_LOG" ]]
mode=fallback
project_install_lidar;project_install_lidar
[[ "$venv_calls" == 1 && "$(wc -l < "$LIDAR_TEST_LOG")" == 2 ]]
APP_DIR="$task_dir/symlink-app";mkdir -p "$APP_DIR/vendor" "$task_dir/external"
ln -s "$task_dir/external" "$APP_DIR/vendor/lidar-tools"
if (project_install_lidar) >/dev/null 2>&1; then echo 'FAIL symlinked decoder directory accepted';exit 1;fi
APP_DIR="$task_dir/unrecognized-app";mkdir -p "$APP_DIR/vendor/lidar-tools"
printf 'keep\n' > "$APP_DIR/vendor/lidar-tools/existing"
if (project_install_lidar) >/dev/null 2>&1; then echo 'FAIL unrecognized decoder directory accepted';exit 1;fi
[[ "$(cat "$APP_DIR/vendor/lidar-tools/existing")" == keep ]]
printf 'PASS installer LiDAR hook: native reuse, repeatable fallback, symlink and directory ownership guards\n'
