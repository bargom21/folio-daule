# Folio · Biblioteca virtual

Biblioteca virtual en PHP, MySQL, HTML y CSS que reúne los libros, guías y materiales de estudio de cada curso y asignatura. Los docentes suben los recursos, el administrador los aprueba y los estudiantes los buscan y leen desde una computadora o un celular.

## Contenido

- `folio/` — la aplicación completa (páginas PHP, estilos, fuentes, base de datos y recursos de prueba). Las instrucciones para instalarla en XAMPP están en `folio/LEEME.txt`.
- `despliegue/` — lo necesario para publicarla en un hosting con PHP y MySQL:
  - `folio_db_hosting.sql`: la estructura de la base sin crear usuarios de MySQL (en un hosting compartido el usuario se crea desde el panel).
  - `alwaysdata.sh`: instalación automática en alwaysdata.
  - `material/`: la guía de estudio de la Revolución Francesa (2.º Bachillerato, Historia) que se publica como recurso aprobado.

## Publicar en alwaysdata (plan gratuito)

1. En el panel, **Databases → MySQL → Add a database**: crear `CUENTA_folio` con *All privileges* para el usuario `CUENTA`, y en **Users** ponerle una contraseña a ese usuario.
2. En **Remote access → SSH**, editar el usuario y activar el ingreso con contraseña.
3. Abrir `https://ssh-CUENTA.alwaysdata.net`, iniciar sesión y ejecutar:

```bash
bash <(curl -fsSL https://raw.githubusercontent.com/bargom21/folio-daule/main/despliegue/alwaysdata.sh)
```

Si el paquete se subió como `folio-daule.zip` a la carpeta principal de la cuenta (por SFTP o WebDAV), en lugar del comando anterior se usa:

```bash
unzip -q folio-daule.zip && FOLIO_SRC=~/folio-daule bash folio-daule/despliegue/alwaysdata.sh
```

El script copia Folio a `~/www`, configura la conexión, crea las tablas con los datos de prueba, publica la guía y cambia la contraseña del administrador por una nueva que muestra al final. Si se vuelve a ejecutar, conserva los datos que ya existan.

## Cuentas de prueba

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@folio.local | la que muestra el script al terminar |
| Docente | psuarez@folio.local | Folio2026* |
| Estudiante | vmoreira@folio.local | Folio2026* |
