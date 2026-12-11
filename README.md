# Sonda Agroclimática — Backend y Dashboard

Aplicación **Laravel 12 + MariaDB** para recibir, guardar y visualizar los datos
de una sonda agroclimática ESP32 de tres estratos.

- Ingesta compatible con el firmware: `POST /api_recibir.php`
- Dashboard sin login (opcionalmente protegido con `ADMIN_TOKEN`)
- Series históricas, tiempo real por polling, salud de la sonda, alertas y
  administración de dispositivos
- Zona horaria: se guarda todo en **UTC** y se muestra en
  `America/Argentina/Buenos_Aires` (configurable con `APP_DISPLAY_TZ`)
- Deploy listo para **EasyPanel** con un único contenedor (php-fpm + nginx +
  scheduler) en el puerto **8080**

---

## 1. Estructura general

| Ruta | Descripción |
|------|-------------|
| `POST /api_recibir.php` | Endpoint que usa el firmware (también `POST /api/recibir`) |
| `GET /api/live` | Estado en vivo (JSON) usado por el dashboard |
| `GET /api/series` | Series agregadas (JSON) |
| `GET /` | Resumen |
| `GET /historico` | Gráficos históricos |
| `GET /salud` | Diagnóstico y eventos del sistema |
| `GET /alertas` | Alertas activas e historial |
| `GET /dispositivos` | Administración de sondas |

Tablas: `dispositivos`, `lecturas`, `eventos_sistema`, `alertas` (más las
estándar de Laravel para sesiones, caché y colas).

---

## 2. Desarrollo local (XAMPP)

Requisitos: PHP 8.2 con `pdo_mysql`, Composer y MariaDB/MySQL.

```powershell
# 1. Crear la base local
C:\xampp\mysql\bin\mysql.exe -uroot -e "CREATE DATABASE IF NOT EXISTS sensor_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Dependencias
C:\xampp\php\php.exe C:\xampp\php\composer.phar install

# 3. Configuración
copy .env.example .env
C:\xampp\php\php.exe artisan key:generate

# 4. Base de datos + sonda de ejemplo + datos de demo
C:\xampp\php\php.exe artisan migrate
C:\xampp\php\php.exe artisan db:seed
C:\xampp\php\php.exe artisan sensor:demo --days=3

# 5. Servidor
C:\xampp\php\php.exe artisan serve --port=8123
```

Abrir <http://127.0.0.1:8123>.

> En local `.env` usa `DB_HOST=127.0.0.1`, `DB_DATABASE=sensor_db`,
> `DB_USERNAME=root`, `DB_PASSWORD=` (XAMPP por defecto).

### Comandos útiles

```powershell
# Crear una sonda de tres estratos y obtener su API key (se muestra una sola vez)
php artisan sensor:crear-dispositivo estratos_01 --nombre="Sonda invernadero"

# Crear una estación exterior
php artisan sensor:crear-dispositivo exterior_01 --tipo=exterior --nombre="Estación exterior"

# Evaluar conectividad ahora (el scheduler lo hace cada minuto)
php artisan sensor:check-offline

# Datos de demostración
php artisan sensor:demo --days=7
```

---

## 3. Contrato de ingesta

El firmware hace `POST` a `https://sensor.displaysur.online/api_recibir.php`
con este JSON (la API key puede ir en el body o en el header `X-API-Key`):

```json
{
  "device_id": "estratos_01",
  "api_key": "la-clave-de-la-sonda",
  "sensor_readings": [
    {
      "estrato_alto":  { "temperature": 24.5, "humidity": 61.2 },
      "estrato_medio": { "temperature": 22.1, "humidity": 65.4 },
      "estrato_bajo":  { "temperature": 20.8, "humidity": 70.1 },
      "luminosity": 12000,
      "infrared": 2100,
      "full_spectrum": 14100,
      "light_sensor": { "saturated": false, "gain": 16, "integration": 1010, "scale": 1.0 },
      "timestamp": 3600,
      "diagnostics": {
        "firmware": "3.0.0",
        "reset_reason": "POWERON",
        "boot_count": 1,
        "power_on": 1, "brownout": 0, "crash_panic": 0,
        "wdt_reset": 0, "sw_reset": 0,
        "upload_ok": 1, "upload_fail": 0,
        "read_ok": 1, "read_fail": 0,
        "free_heap": 180000, "min_free_heap": 170000,
        "rssi": -60
      }
    }
  ]
}
```

Notas:

- `timestamp` es el **uptime** de la sonda, no una fecha. La hora la asigna el
  servidor en UTC.
- La clave se guarda como hash SHA-256; solo se muestra al crearla.
- Reintentos seguros: cada lectura tiene un `lectura_hash` único por dispositivo.
  Un reintento devuelve `200` con `duplicadas: 1`.
- Los eventos (`power_on`, `brownout`, `crash`, `watchdog`, `sw_reset`) se derivan
  de los deltas de los contadores acumulativos entre lecturas.

Respuesta correcta:

```json
{
  "ok": true,
  "device_id": "estratos_01",
  "insertadas": 1,
  "duplicadas": 0,
  "servidor_utc": "2026-12-09T18:00:00+00:00"
}
```

Códigos de error: `400` JSON inválido, `401` API key inválida, `403` dispositivo
inactivo, `404` dispositivo desconocido, `422` payload inválido, `500` error
interno.

### 3.1. Estación exterior

Las estaciones dadas de alta con `tipo = exterior` usan el mismo endpoint y la
misma autenticación, pero envían un bloque `ambient` en lugar de `estrato_*`:

```json
{
  "device_id": "exterior_01",
  "api_key": "la-clave-de-la-estacion",
  "sensor_readings": [
    {
      "ambient": { "temperature": 23.4, "humidity": 67.2 },
      "luminosity": 1240,
      "infrared": 48,
      "full_spectrum": 327,
      "light_sensor": { "saturated": false, "gain": 16, "integration": 1010, "scale": 1.0 },
      "timestamp": 172800,
      "uptime_s": 172800,
      "diagnostics": {
        "firmware": "1.0.0",
        "reset_reason": "POWERON",
        "boot_count": 42,
        "power_on": 12, "brownout": 1, "crash_panic": 0,
        "wdt_reset": 1, "sw_reset": 3,
        "upload_ok": 40, "upload_fail": 2,
        "read_ok": 42, "read_fail": 0,
        "free_heap": 187232, "min_free_heap": 171000,
        "rssi": -61
      }
    }
  ]
}
```

Diferencias con la sonda de estratos:

- `ambient.temperature` / `ambient.humidity` se guardan en la tabla
  `lecturas_exterior` (columnas `temp_ambiente` / `hum_ambiente`).
- `infrared` y `full_spectrum` son cuentas crudas del TSL2561, **no lux**.
  El panel calcula `ratio_ir = infrared / full_spectrum` como indicador
  cualitativo de luz difusa (≈0,25) vs. sol directo (≥0,30).
- `luminosity` se muestra en escala logarítmica porque abarca varios órdenes
  de magnitud entre la noche y el mediodía.
- Valores de ambiente fuera de rango físico se guardan como `NULL`, sin
  rechazar el resto de la lectura.
- El módulo se ve en **Exterior** dentro del panel; resumen, histórico y salud
  se adaptan automáticamente al tipo de equipo.

---

## 4. Despliegue en EasyPanel

### 4.1. Base de datos

1. En EasyPanel, abrir el servicio **MariaDB** (`epp_datasensor`).
2. Verificar/crear la base **`datasensor`** (si EasyPanel creó otra, creala desde
   la pestaña *Databases* o por consola).
3. Usuario: `mariadb`. Contraseña: la definida en EasyPanel.
4. El host interno `epp_datasensor` **solo** es accesible desde la red de
   EasyPanel; no desde tu PC. Por eso las migraciones se ejecutan dentro del
   contenedor.

### 4.2. Aplicación

1. Crear un servicio de tipo **App** apuntando a este repositorio.
2. Build: **Dockerfile** (raíz del repo). EasyPanel lo detecta solo.
3. Puerto del contenedor: **8080**.
4. Variables de entorno (pestaña *Environment*):

```
APP_NAME=Sonda Agroclimática
APP_ENV=production
APP_KEY=base64:...            # php artisan key:generate --show
APP_DEBUG=false
APP_URL=https://sensor.displaysur.online
APP_TIMEZONE=UTC
APP_DISPLAY_TZ=America/Argentina/Buenos_Aires
APP_LOCALE=es
APP_FALLBACK_LOCALE=es

DB_CONNECTION=mysql
DB_HOST=epp_datasensor
DB_PORT=3306
DB_DATABASE=datasensor
DB_USERNAME=mariadb
DB_PASSWORD=<password real>
DB_TIMEZONE=+00:00

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
LOG_LEVEL=warning

# Opcional: si se define, las acciones de administración piden token.
ADMIN_TOKEN=

SENSOR_OFFLINE_MINUTES=5
```

> `APP_KEY` es obligatoria. Generala localmente con
> `php artisan key:generate --show` y pegala en EasyPanel.
>
> Las credenciales reales van **solo** en EasyPanel; no se guardan en el repo.

5. Dominio: `sensor.displaysur.online` → puerto **8080**, con SSL (Let's Encrypt
   desde EasyPanel). Escribí el dominio **sin barra final**: si queda
   `sensor.displaysur.online/`, EasyPanel genera la regla
   `Host("sensor.displaysur.online/")` y Traefik nunca la hace coincidir
   (devuelve 404).
6. Deploy. El `entrypoint.sh` ejecuta automáticamente:

   - `php artisan migrate --force`
   - `php artisan config:cache && route:cache && view:cache`
   - arranca php-fpm, nginx y `php artisan schedule:work` (alertas de offline)

### 4.3. Primera sonda en producción

Opción A — desde el panel: `https://sensor.displaysur.online/dispositivos/crear`.

Opción B — por consola del contenedor:

```bash
php artisan sensor:crear-dispositivo estratos_01 --nombre="Sonda invernadero"
php artisan sensor:crear-dispositivo exterior_01 --tipo=exterior --nombre="Estación exterior"
```

Copiá la API key y cargala en el firmware junto con la URL
`https://sensor.displaysur.online/api_recibir.php`.

### 4.4. Despliegue que quedó activo en el VPS

El servicio `epp_sensor` del proyecto `epp` usa la receta **PHP 8.3** de
EasyPanel (php-fpm + nginx + supervisord), no el `Dockerfile` de este repo. El
código vive en un bind mount del host:

```
/etc/easypanel/projects/epp/sensor/code   →   /code (contenedor)
```

Puesta en marcha realizada:

- `composer install --no-dev --optimize-autoloader` dentro del contenedor.
- `.env` de producción en `/code/.env` (base `datasensor`, host `epp_datasensor`).
- `php artisan migrate --force`, `config:cache`, `route:cache`, `view:cache`.
- Programas de supervisor: `php`, `nginx`, `ide` y **`scheduler`**
  (`php /code/artisan schedule:work`), agregado en
  `/etc/easypanel/projects/epp/sensor/generated/supervisord.conf`.
- `generated/deploy.sh` incluye un bloque que, en cada arranque, aplica
  migraciones, recompila cachés y ajusta permisos de `storage` y
  `bootstrap/cache` a `www-data`.

> Si EasyPanel vuelve a generar `supervisord.conf` o `deploy.sh` (por ejemplo al
> cambiar la configuración del servicio), hay que reponer el programa
> `scheduler` y el bloque de Laravel. Las cachés y migraciones también se pueden
> correr a mano:

```bash
CID=$(docker ps -q -f name=epp_sensor)
docker exec -w /code "$CID" php artisan migrate --force
docker exec -w /code "$CID" php artisan optimize
docker exec -w /code "$CID" supervisorctl restart scheduler
```

Para actualizar el código:

```bash
# desde tu PC, en la raíz del proyecto
tar -czf deploy.tar.gz --exclude=vendor --exclude=.env --exclude=node_modules .
pscp -pw <pass> deploy.tar.gz <usuario>@<host-del-vps>:/tmp/deploy.tar.gz
# en el VPS
sudo tar -xzf /tmp/deploy.tar.gz -C /etc/easypanel/projects/epp/sensor/code
sudo chown -R www-data:www-data /etc/easypanel/projects/epp/sensor/code/storage
```

---

## 5. Alertas

- **Temperatura / humedad** fuera de los umbrales configurados por dispositivo
  (se evalúan por estrato en las sondas y sobre el ambiente en las estaciones
  exteriores).
- **Sensor de luz saturado**.
- **RSSI bajo** (≤ −85 dBm).
- **Sonda fuera de línea** (sin lecturas por más de `offline_minutos`; el
  scheduler la revisa cada minuto). Conviene que `offline_minutos` sea 2–3
  veces el intervalo real de envío: con envíos cada 60 s, 5 minutos tolera
  cuatro lecturas perdidas sin dar falsos positivos.

Las alertas se resuelven automáticamente cuando la condición desaparece o
manualmente desde el panel.

---

## 6. Seguridad

- El panel no tiene login, tal como se definió. Si querés restringir las
  acciones de administración (crear/editar/borrar dispositivos, resolver
  alertas), definí `ADMIN_TOKEN` en EasyPanel: la primera vez que se intente una
  acción se va a pedir el token y queda guardado en la sesión.
- Las API keys se guardan hasheadas (SHA-256). Al regenerar una clave, la sonda
  deja de enviar hasta que se actualice el firmware.
- Se toleran reintentos y duplicados sin generar filas repetidas.
- Rate limit de ingesta: 120 requests/minuto por IP.

---

## 7. Estructura del proyecto

```
app/
  Console/Commands/        sensor:crear-dispositivo, sensor:check-offline, sensor:demo
  Http/Controllers/Api/    Ingesta, Live, Series
  Http/Controllers/Dashboard/
  Http/Middleware/         EnsureAdminToken
  Models/                  Dispositivo, Lectura, EventoSistema, Alerta
  Services/                IngestaService, EventosService, AlertasService, SeriesService
  Support/Fmt.php          Formato de fechas/números para el dashboard
database/migrations/       4 tablas propias + estándar de Laravel
docker/                    nginx.conf, supervisord.conf, php.ini, entrypoint.sh
public/                    css/app.css, js/app.js, api_recibir.php
resources/views/           layout + dashboard + dispositivos + admin
routes/                    web.php (dashboard + ingesta), api.php, console.php
Dockerfile                 imagen de producción (puerto 8080)
```
