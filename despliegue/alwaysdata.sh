#!/usr/bin/env bash
# =====================================================================
# Folio · Despliegue en alwaysdata
# Se ejecuta UNA vez en la consola SSH de la cuenta (https://ssh-CUENTA.alwaysdata.net):
#   bash <(curl -fsSL https://raw.githubusercontent.com/bargom21/folio-daule/main/despliegue/alwaysdata.sh)
# Antes, en el panel de alwaysdata:
#   - Databases > MySQL > Add a database: CUENTA_folio, con "All privileges" para el usuario CUENTA
#   - Databases > MySQL > Users: ponerle una contraseña conocida a ese usuario
# =====================================================================
set -euo pipefail

CUENTA="${FOLIO_CUENTA:-$(whoami)}"
DB_HOST="${FOLIO_DB_HOST:-mysql-${CUENTA}.alwaysdata.net}"
DB_NAME="${FOLIO_DB_NAME:-${CUENTA}_folio}"
WWW="${FOLIO_WWW:-$HOME/www}"
REPO="https://github.com/bargom21/folio-daule.git"

echo "== Folio: despliegue en la cuenta ${CUENTA} =="
read -r -p "Usuario de MySQL [${CUENTA}]: " DB_USER
DB_USER="${DB_USER:-${CUENTA}}"
read -r -s -p "Contraseña de ese usuario de MySQL: " DB_PASS; echo
export MYSQL_PWD="$DB_PASS"
sql() { mysql --default-character-set=utf8mb4 -h "$DB_HOST" -u "$DB_USER" "$DB_NAME" "$@"; }

echo "-> Probando la conexión con ${DB_NAME} en ${DB_HOST}..."
sql -e "SELECT 1" >/dev/null || { echo "No se pudo conectar. Revisa la base, el usuario y la contraseña."; exit 1; }

echo "-> Descargando Folio..."
DESCARGA=""
if [ -d "${FOLIO_SRC:-}" ]; then SRC="$FOLIO_SRC"; else
  DESCARGA="$(mktemp -d "$HOME/.folio-descarga.XXXXXX")"
  git clone --depth 1 "$REPO" "$DESCARGA/folio-daule" >/dev/null 2>&1
  SRC="$DESCARGA/folio-daule"; fi

echo "-> Copiando archivos a ${WWW}..."
mkdir -p "$WWW"
rm -f "$WWW/index.html"
cp -R "$SRC/folio/." "$WWW/"

echo "-> Configurando la conexión a la base de datos..."
WWW_DIR="$WWW" DB_HOST="$DB_HOST" DB_NAME="$DB_NAME" DB_USER="$DB_USER" DB_PASS="$DB_PASS" php -r '
$f = getenv("WWW_DIR") . "/includes/conexion.php";
$c = file_get_contents($f);
$c = str_replace("mysql:host=localhost;dbname=folio_db;charset=utf8mb4",
                 "mysql:host=" . getenv("DB_HOST") . ";dbname=" . getenv("DB_NAME") . ";charset=utf8mb4", $c);
$c = str_replace("\x27folio_app\x27, \x27una_clave_segura\x27",
                 var_export(getenv("DB_USER"), true) . ", " . var_export(getenv("DB_PASS"), true), $c);
file_put_contents($f, $c);'
grep -q "$DB_NAME" "$WWW/includes/conexion.php" || { echo "No se pudo escribir includes/conexion.php"; exit 1; }

# Límites de subida de PHP y protección de .user.ini
printf 'upload_max_filesize = 25M\npost_max_size = 30M\n' > "$WWW/.user.ini"
printf '<Files ".user.ini">\n  Require all denied\n</Files>\n' > "$WWW/.htaccess"

if sql -N -e "SHOW TABLES LIKE 'usuarios'" | grep -q usuarios; then
  echo "-> La base ya tiene las tablas de Folio: se conservan los datos."
else
  echo "-> Creando las tablas y la carga inicial..."
  sql < "$SRC/despliegue/folio_db_hosting.sql"
  echo "-> Importando las cuentas y los recursos de prueba..."
  sql < "$WWW/sql/datos_demo.sql"
fi

echo "-> Publicando la guía de la Revolución Francesa..."
if [ "$(sql -N -e "SELECT COUNT(*) FROM recursos WHERE titulo LIKE 'La Revolución Francesa (1789%'")" = "0" ]; then
  NOMBRE="$(php -r 'echo bin2hex(random_bytes(16));').pdf"
  cp "$SRC/despliegue/material/Guia_Revolucion_Francesa_2BGU.pdf" "$WWW/uploads/$NOMBRE"
  TAM=$(stat -c %s "$WWW/uploads/$NOMBRE")
  sql -e "INSERT INTO recursos (titulo, autor, descripcion, tipo, curso_id, asignatura_id, docente_id,
            archivo, tamano, estado, revisado_por, revisado_en, lecturas, creado_en)
          SELECT 'La Revolución Francesa (1789–1799): guía de estudio', 'Área de Ciencias Sociales',
                 'Antiguo Régimen, causas, etapas, Declaración de los Derechos, Napoleón, consecuencias y su relación con la independencia del Ecuador. Incluye actividades y autoevaluación con solucionario.',
                 'guia', c.id, a.id, u.id, '$NOMBRE', $TAM, 'aprobado',
                 (SELECT id FROM usuarios WHERE rol = 'admin' ORDER BY id LIMIT 1), NOW(), 0, NOW()
          FROM cursos c, asignaturas a, usuarios u
          WHERE c.nombre = '2.º Bachillerato' AND a.nombre = 'Historia' AND u.correo = 'psuarez@folio.local'"
fi

echo "-> Cambiando la contraseña inicial del administrador..."
NUEVA="$(php -r '$c="ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789"; $s=""; for ($i = 0; $i < 12; $i++) { $s .= $c[random_int(0, strlen($c) - 1)]; } echo $s;')"
HASH="$(NUEVA="$NUEVA" php -r 'echo password_hash(getenv("NUEVA"), PASSWORD_DEFAULT);')"
sql -e "UPDATE usuarios SET clave = '$HASH' WHERE correo = 'admin@folio.local'"

if [ -n "$DESCARGA" ]; then rm -rf "$DESCARGA"; fi
unset MYSQL_PWD
echo
echo "========================================================"
echo " Folio quedó publicado en: https://${CUENTA}.alwaysdata.net/"
echo " Administrador: admin@folio.local"
echo " Contraseña nueva del administrador: ${NUEVA}   (anótala)"
echo " Cuentas de prueba (docentes y estudiantes): contraseña Folio2026*"
echo "========================================================"
