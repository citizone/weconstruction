#!/usr/bin/env bash
# ==============================================================================
# TRÌNH ĐIỀU KHIỂN WE CONSTRUCTION (DOCKER COMPOSE 100%) - TỰ ĐỘNG ĐỊNH VỊ ROOT DIR
# ==============================================================================

set -e

resolve_target_dir() {
    local source="${BASH_SOURCE[0]}"
    while [ -h "$source" ]; do
        local dir="$(cd -P "$(dirname "$source")" >/dev/null 2>&1 && pwd)"
        source="$(readlink "$source")"
        [[ $source != /* ]] && source="$dir/$source"
    done
    local script_dir="$(cd -P "$(dirname "$source")" >/dev/null 2>&1 && pwd)"

    if [ -f "$script_dir/scripts/manage.sh" ]; then
        echo "$script_dir"
        return 0
    fi

    for candidate in "/www/wwwroot/weconstruction" "/var/www/weconstruction" "$PWD"; do
        if [ -n "$candidate" ] && [ -f "$candidate/scripts/manage.sh" ]; then
            echo "$candidate"
            return 0
        fi
    done

    echo "$script_dir"
}

PROJECT_DIR="$(resolve_target_dir)"
cd "$PROJECT_DIR" || exit 1
export PROJECT_DIR
export WE_ROOT_DIR="$PROJECT_DIR"

if [ "$(id -u 2>/dev/null)" = "0" ] && [ -d "/usr/local/bin" ] && [ ! -L "/usr/local/bin/manage" ] && [ ! -f "/usr/local/bin/manage" ]; then
    ln -sf "$PROJECT_DIR/manage.sh" /usr/local/bin/manage 2>/dev/null || true
fi

exec bash "$PROJECT_DIR/scripts/manage.sh" "$@"
