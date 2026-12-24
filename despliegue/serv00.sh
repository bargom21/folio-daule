#!/usr/bin/env bash
# =====================================================================
# Folio · Despliegue en serv00 (servidor FreeBSD)
#
# 1. En el panel DevilWEB, pestaña MySQL > "+ Add database": crear una base
#    con un usuario nuevo y su contraseña. Anotar los nombres que muestra el panel.
# 2. Entrar por SSH (en Windows, desde PowerShell):  ssh LOGIN@sN.serv00.com
# 3. Ejecutar:
#      git clone --depth 1 https://github.com/bargom21/folio-daule.git ~/folio-daule
#      bash ~/folio-daule/despliegue/serv00.sh
#
# Para volver a ejecutarlo más adelante:  cd ~/folio-daule && git pull && bash despliegue/serv00.sh
# Si la base ya tiene las tablas de Folio, los datos se conservan.
# =====================================================================
set -euo pipefail

LOGIN="${FOLIO_LOGIN:-$(whoami)}"
DOMINIO="${FOLIO_DOMINIO:-${LOGIN}.serv00.net}"
SRC="${FOLIO_SRC:-$(cd "$(dirname "$0")/.." && pwd)}"
WWW="${FOLIO_WWW:-$HOME/domains/${DOMINIO}/public_html}"

[ -f "$SRC/despliegue/folio_db_hosting.sql" ] || { echo "No encuentro los archivos de Folio en ${SRC}."; exit 1; }

echo "== Folio: despliegue en serv00 para ${DOMINIO} =="

# Servidor MySQL: s13.serv00.com usa mysql13.serv00.com
NUM="$(hostname | sed -n 's/^s\([0-9][0-9]*\)\..*/\1/p')"
if [ -n "${FOLIO_DB_HOST:-}" ]; then DB_HOST="$FOLIO_DB_HOST"
elif [ -n "$NUM" ]; then DB_HOST="mysql${NUM}.serv00.com"
else read -r -p "Servidor MySQL (por ejemplo mysql13.serv00.com): " DB_HOST; fi
echo "-> Servidor MySQL: ${DB_HOST}"

if command -v devil >/dev/null 2>&1; then
  echo "-> Bases de datos de la cuenta:"
  devil mysql db list 2>/dev/null || true
fi
echo "(Los nombres exactos aparecen en DevilWEB, pestaña MySQL.)"
DB_NAME=""; DB_USER=""; DB_PASS=""
while [ -z "$DB_NAME" ]; do read -r -p "Nombre de la base de datos: " DB_NAME; done
while [ -z "$DB_USER" ]; do read -r -p "Usuario de MySQL: " DB_USER; done
while [ -z "$DB_PASS" ]; do
  read -r -s -p "Contraseña de ese usuario: " DB_PASS; echo
  case "$DB_PASS" in
    *\"*|*\\*) echo "Esa contraseña tiene comillas dobles o barras invertidas. Cámbiala en DevilWEB por una sin esos signos."; DB_PASS="" ;;
  esac
done

# Archivo temporal de opciones para el cliente mysql (solo lo lee el dueño)
CNF="$(umask 077; mktemp "$HOME/.folio-mysql.XXXXXX")"
trap 'rm -f "$CNF"' EXIT
printf '[client]\nhost="%s"\nuser="%s"\npassword="%s"\ndefault-character-set=utf8mb4\n' \
  "$DB_HOST" "$DB_USER" "$DB_PASS" > "$CNF"
sql() { mysql --defaults-extra-file="$CNF" "$DB_NAME" "$@"; }

echo "-> Probando la conexión con ${DB_NAME}..."
sql -e "SELECT 1" >/dev/null || { echo "No se pudo conectar. Revisa la base, el usuario y la contraseña."; exit 1; }

if [ ! -d "$HOME/domains/${DOMINIO}" ] && command -v devil >/dev/null 2>&1; then
  echo "-> Creando el sitio ${DOMINIO} (PHP)..."
  devil www add "$DOMINIO" php
fi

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
  TAM="$(php -r 'echo filesize($argv[1]);' "$WWW/uploads/$NOMBRE")"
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

if command -v curl >/dev/null 2>&1 && [ -z "${FOLIO_SIN_PRUEBA_WEB:-}" ]; then
  echo "-> Comprobando el sitio publicado..."
  INICIO="$(curl -s -o /dev/null -w '%{http_code}' "https://${DOMINIO}/" || true)"
  SQLWEB="$(curl -s -o /dev/null -w '%{http_code}' "https://${DOMINIO}/sql/datos_demo.sql" || true)"
  echo "   Página de inicio: ${INICIO} (debe ser 200)"
  echo "   Carpeta sql/: ${SQLWEB} (debe ser 403, es decir, bloqueada)"
  [ "$SQLWEB" = "403" ] || echo "   OJO: la carpeta sql/ no quedó bloqueada; avisa antes de compartir el link."
fi

echo
echo "========================================================"
echo " Folio quedó publicado en: https://${DOMINIO}/"
echo " Administrador: admin@folio.local"
echo " Contraseña nueva del administrador: ${NUEVA}   (anótala)"
echo " Cuentas de prueba (docentes y estudiantes): contraseña Folio2026*"
echo " Recuerda: serv00 borra las cuentas que pasan 90 días sin"
echo " iniciar sesión en el panel DevilWEB o por SSH."
echo "========================================================"
