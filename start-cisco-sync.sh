#!/bin/bash
#
# start-cisco-sync.sh — Gestor de la suite de sincronización Cisco (FALLBACK MANUAL).
#
# La vía canónica en producción es Horizon + scheduler:
#   php artisan horizon
#   * * * * * php artisan schedule:run
#
# Este script solo inicia bucles `--loop` para entornos sin Horizon o para
# diagnóstico. Para habilitarlo explícitamente:
#   CISCO_SYNC_ALLOW_LOOPS=1 ./start-cisco-sync.sh start
#
# Uso:
#   ./start-cisco-sync.sh [start|stop|restart|status]   (acción por defecto: restart)
#   ./start-cisco-sync.sh stop   # detiene bucles legacy (siempre permitido)
#
# Variables de entorno opcionales:
#   CISCO_SYNC_APP_DIR        Directorio de la app (default: /var/www/opsis o cwd).
#   CISCO_SYNC_PID_FILE       Archivo de PIDs (default: /var/run/cisco-sync.pid).
#   CISCO_SYNC_LOG_FILE       Archivo de log (default: /var/log/cisco-sync.log).
#   CISCO_SYNC_LOCK_FILE      Archivo de lock (default: ${PID_FILE}.lock).
#   CISCO_SYNC_MAX_LOG_BYTES  Tamaño antes de rotar el log (default: 50 MB).
#
set -uo pipefail

APP_DIR="${CISCO_SYNC_APP_DIR:-/var/www/opsis}"
if [ ! -d "$APP_DIR" ]; then
    APP_DIR="$(pwd)"
fi

PID_FILE="${CISCO_SYNC_PID_FILE:-/var/run/cisco-sync.pid}"
LOG_FILE="${CISCO_SYNC_LOG_FILE:-/var/log/cisco-sync.log}"
LOCK_FILE="${CISCO_SYNC_LOCK_FILE:-${PID_FILE}.lock}"
MAX_LOG_BYTES="${CISCO_SYNC_MAX_LOG_BYTES:-52428800}"

LABELS=(
    "cisco"
    "cuic-realtime"
    "cuic-etl"
)

COMMANDS=(
    "php artisan cisco:sync --loop --interval=5"
    "php artisan cuic:sync-realtime --loop --interval=15"
    "php artisan cuic:sync --loop --interval=300 --minutes=60"
)

umask 022

# Función de logging
log() {
    local message
    message="$(date '+%Y-%m-%d %H:%M:%S') - $1"
    echo "$message"
    printf '%s\n' "$message" 2>/dev/null >> "$LOG_FILE" || true
}

# Valida que se pueda escribir en el archivo indicado (o en su directorio).
ensure_writable() {
    local path="$1"
    local dir
    dir="$(dirname "$path")"

    if [ ! -d "$dir" ]; then
        log "ERROR: el directorio '$dir' no existe (archivo: $path)."
        exit 1
    fi

    if [ -f "$path" ] && [ -w "$path" ]; then
        return 0
    fi

    if [ ! -w "$dir" ]; then
        log "ERROR: sin permisos de escritura en '$path'. Ejecuta como root o define CISCO_SYNC_PID_FILE / CISCO_SYNC_LOG_FILE."
        exit 1
    fi
}

# Verifica que el PID siga vivo Y que su línea de comandos coincida con la esperada.
# Evita matar un proceso ajeno si el PID fue reciclado.
pid_is_ours() {
    local pid="$1"
    local expected="$2"

    [ -n "$pid" ] || return 1

    ps -p "$pid" -o args= 2>/dev/null | grep -Fq -- "$expected"
}

# Detiene todos los procesos registrados en el PID_FILE.
stop_process() {
    if [ ! -s "$PID_FILE" ]; then
        log "No hay procesos registrados en $PID_FILE."
        rm -f "$PID_FILE"
        return 0
    fi

    local label pid cmd
    local -a tracked=()

    log "Deteniendo procesos existentes..."

    while IFS='|' read -r label pid cmd; do
        [ -n "${pid:-}" ] || continue

        if pid_is_ours "$pid" "$cmd"; then
            log "Enviando SIGTERM [$label] PID: $pid"
            kill "$pid" 2>/dev/null || true
            tracked+=("$label|$pid|$cmd")
        else
            log "[$label] PID $pid ya no está activo; se ignora."
        fi
    done < "$PID_FILE"

    # Espera hasta 10 segundos a que terminen ordenadamente.
    local waited=0
    local alive entry tracked_label tracked_pid tracked_cmd
    while [ "$waited" -lt 10 ]; do
        alive=0
        for entry in "${tracked[@]:-}"; do
            IFS='|' read -r tracked_label tracked_pid tracked_cmd <<< "$entry"
            if pid_is_ours "$tracked_pid" "$tracked_cmd"; then
                alive=1
            fi
        done

        [ "$alive" -eq 0 ] && break

        sleep 1
        waited=$((waited + 1))
    done

    # Forzar terminación si siguen activos.
    for entry in "${tracked[@]:-}"; do
        IFS='|' read -r tracked_label tracked_pid tracked_cmd <<< "$entry"
        if pid_is_ours "$tracked_pid" "$tracked_cmd"; then
            log "Forzando SIGKILL [$tracked_label] PID: $tracked_pid"
            kill -9 "$tracked_pid" 2>/dev/null || true
        fi
    done

    rm -f "$PID_FILE"
}

# Inicia un comando y registra su PID junto con su línea de comandos.
start_one() {
    local label="$1"
    local cmd="$2"
    local -a args=()

    read -r -a args <<< "$cmd"

    # Cierra el fd 9 (lock) en el hijo para no heredar el flock.
    nohup "${args[@]}" >> "$LOG_FILE" 2>&1 9>&- &
    local pid=$!

    printf '%s|%s|%s\n' "$label" "$pid" "$cmd" >> "$PID_FILE"
    log "Iniciado [$label] PID: $pid -> $cmd"
}

# Inicia todos los comandos definidos.
start_process() {
    cd "$APP_DIR" || {
        log "ERROR: No se puede acceder a $APP_DIR"
        exit 1
    }

    log "Iniciando suite de comandos Cisco Sync..."

    : > "$PID_FILE"

    local i
    for i in "${!COMMANDS[@]}"; do
        start_one "${LABELS[$i]}" "${COMMANDS[$i]}"
    done

    log "Todos los procesos iniciados. PIDs guardados en $PID_FILE"
    log "Para monitorear: tail -f $LOG_FILE"
}

# Rota el log si supera el tamaño máximo (conserva un backup).
rotate_log() {
    [ -f "$LOG_FILE" ] || return 0

    local size
    size="$(stat -c%s "$LOG_FILE" 2>/dev/null || echo 0)"

    if [ "$size" -ge "$MAX_LOG_BYTES" ]; then
        mv -f "$LOG_FILE" "${LOG_FILE}.1" 2>/dev/null || true
        log "Log rotado (>= ${MAX_LOG_BYTES} bytes) a ${LOG_FILE}.1"
    fi
}

status_process() {
    if [ ! -s "$PID_FILE" ]; then
        log "Sin procesos registrados ($PID_FILE no existe o está vacío)."
        return 1
    fi

    local label pid cmd
    local state=0

    while IFS='|' read -r label pid cmd; do
        if pid_is_ours "$pid" "$cmd"; then
            log "[$label] ACTIVO PID: $pid"
        else
            log "[$label] DETENIDO (último PID: $pid)"
            state=1
        fi
    done < "$PID_FILE"

    return "$state"
}

# Evita ejecuciones concurrentes (cron + manual).
acquire_lock() {
    exec 9>"$LOCK_FILE" || {
        log "ERROR: no se puede crear el lock '$LOCK_FILE'."
        exit 1
    }

    if ! flock -n 9; then
        log "Otra instancia del script está en ejecución (lock: $LOCK_FILE). Abortando."
        exit 0
    fi
}

# Main
ACTION="${1:-restart}"

case "$ACTION" in
    start|stop|restart|status) ;;
    *)
        echo "Uso: $0 [start|stop|restart|status]" >&2
        exit 2
        ;;
esac

ensure_writable "$LOG_FILE"
ensure_writable "$PID_FILE"
acquire_lock

log "========================================="
log "Gestión de sincronización Cisco — acción: $ACTION"
log "========================================="

# Consolidación: Horizon + scheduler es la vía canónica. Sin permiso explícito,
# el script limpia bucles legacy y no arranca nuevos.
if [ "${CISCO_SYNC_ALLOW_LOOPS:-0}" != "1" ] && { [ "$ACTION" = "start" ] || [ "$ACTION" = "restart" ]; }; then
    log "AVISO: la vía canónica es Horizon + scheduler (php artisan horizon + schedule:run)."
    log "Este script queda como fallback manual. Deteniendo bucles legacy, si existían."
    log "Para iniciar los bucles manualmente: CISCO_SYNC_ALLOW_LOOPS=1 $0 $ACTION"
    stop_process
    exit 0
fi

case "$ACTION" in
    start)
        rotate_log
        start_process
        ;;
    stop)
        stop_process
        ;;
    status)
        status_process || exit 1
        ;;
    restart)
        log "Reiniciando procesos para asegurar estado fresco..."
        stop_process
        rotate_log
        start_process
        ;;
esac

log "Script completado."
