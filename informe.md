# TAS6 — WordPress y MySQL con Docker Compose

**Asignatura:** Tendencias Tecnológicas  
**Semana:** 6 · M2  
**Estudiante:** Pablo Ortega  
**Carrera:** Desarrollo de Software · **Curso:** cuarto semestre  
**Instituto:** Instituto Sudamericano  
**Fecha de ejecución:** 30 de noviembre de 2026

## 1. Objetivo

Desplegar WordPress y MySQL mediante Docker Compose, configurar su comunicación en una red propia, utilizar volúmenes para conservar la información y completar la instalación y el acceso al panel de WordPress desde el navegador.

## 2. Resumen de la práctica

El sitio quedó disponible en **http://localhost:8086/** y el panel en **http://localhost:8086/wp-admin/**, mientras Docker Desktop y los servicios estén encendidos en el equipo de la práctica. Estas direcciones son locales: otra persona no puede abrir el sitio desde su propio equipo utilizando ese mismo localhost.

El proyecto se ejecutó con dos servicios, `mysql` y `wordpress`. Se publicó únicamente el puerto web en la dirección de bucle local. La base de datos no tiene un puerto publicado en Windows. Además de comprobar el acceso al panel, se creó una entrada y un archivo adjunto para verificar qué ocurre al eliminar y volver a crear los contenedores conservando los volúmenes.

**Resultado:** 19 de 19 comprobaciones correctas. La evidencia estructurada se encuentra en [resultados.json](evidencias/resultados.json).

## 3. Fundamentos

### 3.1. Docker y Docker Compose

Una imagen proporciona el sistema de archivos y los componentes con los que se crea un contenedor. En esta práctica utilicé imágenes oficiales, una para MySQL y otra para WordPress con PHP y Apache. Cada contenedor tiene una función distinta. Compose reúne las definiciones de servicios, red, almacenamiento y parámetros de conexión en un archivo YAML, de manera que el conjunto puede iniciarse con un mismo comando. [Docker Compose](https://docs.docker.com/compose/).

### 3.2. WordPress y MySQL

WordPress es el sistema de gestión de contenidos utilizado para instalar el sitio y administrar entradas. Su imagen incluye el servidor web Apache y PHP. MySQL conserva información estructurada del sitio, como usuarios, opciones y entradas. WordPress utiliza un usuario específico de la base de datos, en lugar de la cuenta root. Los parámetros `WORDPRESS_DB_*` corresponden a los valores de `MYSQL_DATABASE`, `MYSQL_USER` y la contraseña compartida. [Imagen oficial de WordPress](https://hub.docker.com/_/wordpress), [imagen oficial de MySQL](https://hub.docker.com/_/mysql).

### 3.3. Red y disponibilidad

Ambos servicios se conectan a una red `bridge` declarada en Compose. WordPress encuentra la base mediante el nombre de servicio `mysql`, utilizando el DNS de Docker; no depende de una IP interna fija. `localhost` dentro del contenedor de WordPress se refiere a ese mismo contenedor, por lo que el servidor de base de datos se configuró como `mysql:3306`. [Redes en Compose](https://docs.docker.com/compose/how-tos/networking/).

Una dependencia de arranque no garantiza por sí sola que una base ya pueda aceptar consultas. Por eso se añadió un `healthcheck` que realiza `SELECT 1` y `depends_on` con `condition: service_healthy`: WordPress se inicia después de que MySQL supera esa comprobación. [Orden de arranque](https://docs.docker.com/compose/how-tos/startup-order/).

### 3.4. Volúmenes y secretos

El sistema de archivos de un contenedor puede sustituirse al recrearlo. Por eso el directorio `/var/lib/mysql` se guarda en un volumen y `/var/www/html` en otro. Los volúmenes tienen un ciclo de vida distinto al del contenedor. En la prueba se conservaron expresamente con `docker compose down` sin `-v`. Esto demuestra persistencia, pero no sustituye una copia de seguridad. [Volúmenes de Docker](https://docs.docker.com/engine/storage/volumes/).

Las contraseñas se generaron en archivos privados excluidos de Git y se proporcionaron como secretos montados en `/run/secrets/`, mediante variables terminadas en `_FILE`. Compose local no convierte esos archivos en una bóveda cifrada: los archivos de origen deben conservarse con acceso restringido. El script de preparación no imprime ni sobrescribe contraseñas existentes. [Secretos en Compose](https://docs.docker.com/compose/how-tos/use-secrets/).

## 4. Entorno utilizado

| Componente | Valor registrado |
|---|---|
| Equipo anfitrión | Windows; Docker Desktop con contenedores Linux |
| Docker Engine | 29.4.1 |
| Docker Compose | 5.1.3 |
| Proyecto Compose | tas6-wordpress-pablo |
| WordPress | 7.1.5 |
| PHP | 8.3.37 |
| MySQL | 8.4.13 |
| Imagen WordPress | wordpress:php8.3-apache |
| Imagen MySQL | mysql:8.4 |
| Puerto web | 127.0.0.1:8086 → 80/tcp |
| Base de datos y usuario | wordpress / wp_user |
| Red del proyecto | tas6-wordpress-pablo_red_wordpress |
| Volumen MySQL | tas6-wordpress-pablo_mysql_data |
| Volumen WordPress | tas6-wordpress-pablo_wordpress_data |

Las etiquetas de las imágenes pueden actualizarse. Para identificar exactamente las imágenes descargadas se incluyeron sus identificadores y digests en [imagenes.lock.json](imagenes.lock.json).

## 5. Configuración de Docker Compose

El archivo [docker-compose.yml](docker-compose.yml) utilizado fue:

```yaml
name: tas6-wordpress-pablo

services:
  mysql:
    image: mysql:8.4
    restart: unless-stopped
    environment:
      MYSQL_DATABASE: wordpress
      MYSQL_USER: wp_user
      MYSQL_PASSWORD_FILE: /run/secrets/db_password
      MYSQL_ROOT_PASSWORD_FILE: /run/secrets/db_root_password
    secrets:
      - db_password
      - db_root_password
    volumes:
      - mysql_data:/var/lib/mysql
    networks:
      - red_wordpress
    healthcheck:
      test:
        - CMD-SHELL
        - MYSQL_PWD="$$(cat /run/secrets/db_root_password)" mysql --protocol=TCP --host=127.0.0.1 --user=root --batch --skip-column-names --execute='SELECT 1' >/dev/null
      interval: 10s
      timeout: 5s
      retries: 24
      start_period: 40s
    mem_limit: 1g
    cpus: 1.0

  wordpress:
    image: wordpress:php8.3-apache
    restart: unless-stopped
    depends_on:
      mysql:
        condition: service_healthy
    ports:
      - "127.0.0.1:8086:80"
    environment:
      WORDPRESS_DB_HOST: mysql:3306
      WORDPRESS_DB_NAME: wordpress
      WORDPRESS_DB_USER: wp_user
      WORDPRESS_DB_PASSWORD_FILE: /run/secrets/db_password
    secrets:
      - db_password
    volumes:
      - wordpress_data:/var/www/html
    networks:
      - red_wordpress
    healthcheck:
      test:
        - CMD
        - php
        - -r
        - "exit(@fsockopen('127.0.0.1', 80) ? 0 : 1);"
      interval: 10s
      timeout: 5s
      retries: 12
      start_period: 20s
    mem_limit: 512m
    cpus: 1.0

networks:
  red_wordpress:
    driver: bridge

volumes:
  mysql_data:
  wordpress_data:

secrets:
  db_password:
    file: ./.local/secrets/db_password.txt
  db_root_password:
    file: ./.local/secrets/db_root_password.txt
```

### Explicación de las decisiones

- `MYSQL_DATABASE` y `MYSQL_USER` crean la base y el usuario de la práctica al inicializar un volumen vacío. Las variables de inicialización no cambian automáticamente las cuentas de una base que ya contiene datos.
- `MYSQL_PASSWORD_FILE` y `WORDPRESS_DB_PASSWORD_FILE` apuntan al mismo secreto. MySQL recibe además su secreto de root, que WordPress no tiene montado.
- `WORDPRESS_DB_HOST: mysql:3306` conecta la aplicación con el servicio de la base a través de la red de Docker.
- `127.0.0.1:8086:80` permite abrir la web desde Windows. No se publicó el puerto de MySQL.
- Los volúmenes `mysql_data` y `wordpress_data` conservan respectivamente los datos de la base y los archivos de WordPress.
- Los límites configurados son 1 CPU y 1 GiB para MySQL, y 1 CPU y 512 MiB para WordPress. Son límites máximos, no reservas de memoria.
- `restart: unless-stopped` permite que los servicios vuelvan a arrancar con Docker, salvo que se hayan detenido expresamente.

## 6. Desarrollo y evidencias

### Preparación y arranque

Creé la carpeta del proyecto y preparé los archivos de secretos. Después validé el archivo y descargué las imágenes. Docker Desktop estaba detenido al comenzar, por lo que se inició antes de ejecutar los servicios.

```powershell
cd C:\Users\pablo\practica_wordpress_compose_semana6
.\scripts\preparar_secretos.ps1
docker compose config --quiet
docker compose pull
docker compose up -d --wait --wait-timeout 180
docker compose ps
```

El administrador de WordPress se configuró durante el instalador del navegador. Su usuario es `pablo_ortega`; la contraseña y los archivos de acceso se conservan únicamente en `.local/`, fuera de la entrega. Se utilizó el correo ficticio `pablo@example.test` para este sitio de laboratorio. El panel instalado utiliza las etiquetas de interfaz que aparecen en las capturas.

### Contenido de prueba

Para disponer de datos identificables creé la entrada **Práctica TAS6: WordPress y MySQL con Docker Compose** y un archivo adjunto de texto, ambos con el marcador `TAS6-PABLO-20261130`. La creación se realizó mediante funciones de WordPress, utilizando el script PHP incluido; no se insertaron filas manualmente en sus tablas. El instalador y el inicio de sesión sí se realizaron desde el navegador.

```powershell
python .\scripts\ejecutar_php.py crear-contenido.php
python .\scripts\ejecutar_php.py verificar-sitio.php
```

La herramienta Python conserva UTF-8 al enviar el script y lo ejecuta dentro del contenedor como `www-data`. La verificación carga WordPress y consulta MySQL con su configuración; no imprime contraseñas.

### Evidencia 01. Entorno y validación de Docker Compose

Docker y Compose respondieron correctamente. La configuración fue validada y se identificaron los servicios mysql y wordpress.

![Evidencia 01. Entorno y validación de Docker Compose](evidencias/01-entorno-docker.png)

### Evidencia 02. Configuración del servicio MySQL

Se definieron la base wordpress, el usuario wp_user, contraseñas mediante archivos privados, el volumen de datos y una comprobación SQL de disponibilidad.

![Evidencia 02. Configuración del servicio MySQL](evidencias/02-configuracion-mysql.png)

### Evidencia 03. Configuración de WordPress, red y volúmenes

WordPress usa mysql:3306 como destino de base de datos, publica el puerto local 8086 y comparte la red del proyecto con MySQL.

![Evidencia 03. Configuración de WordPress, red y volúmenes](evidencias/03-configuracion-wordpress.png)

### Evidencia 04. Ejecución de los servicios con Compose

Compose creó los recursos propios de la práctica y dejó ambos contenedores en estado healthy.

![Evidencia 04. Ejecución de los servicios con Compose](evidencias/04-inicio-servicios.png)

### Evidencia 05. Instalador de WordPress en el navegador

El navegador accedió al instalador servido por el contenedor de WordPress.

![Evidencia 05. Instalador de WordPress en el navegador](evidencias/05-instalador-inicial.png)

### Evidencia 06. Configuración inicial del sitio

Se configuró el título del sitio, el administrador y un correo ficticio de laboratorio. La contraseña permanece oculta.

![Evidencia 06. Configuración inicial del sitio](evidencias/06-configuracion-instalacion.png)

### Evidencia 07. Instalación inicial completada

WordPress confirmó la instalación y permitió continuar al inicio de sesión.

![Evidencia 07. Instalación inicial completada](evidencias/07-instalacion-completa.png)

### Evidencia 08. Acceso autenticado al panel de administración

Se inició sesión con el administrador de la práctica y se accedió al escritorio de WordPress.

![Evidencia 08. Acceso autenticado al panel de administración](evidencias/08-panel-administracion.png)

### Evidencia 09. Entrada de prueba visible desde el navegador

La entrada publicada describe los servicios, la comunicación y los volúmenes. Su marcador permite identificar la prueba de persistencia.

![Evidencia 09. Entrada de prueba visible desde el navegador](evidencias/09-entrada-publicada.png)

### Evidencia 10. Red, almacenamiento y conexión con MySQL

Los dos servicios comparten la red y tienen volúmenes distintos. La comprobación PHP consulta MySQL desde WordPress con el usuario wp_user.

![Evidencia 10. Red, almacenamiento y conexión con MySQL](evidencias/10-red-volumenes-conexion.png)

### Evidencia 11. Recreación de los contenedores conservando los volúmenes

Se ejecutaron down sin -v y up. Los contenedores se sustituyeron; los volúmenes se conservaron.

![Evidencia 11. Recreación de los contenedores conservando los volúmenes](evidencias/11-recreacion-contenedores.png)

### Evidencia 12. Persistencia de la base de datos y de los archivos

Después de recrear, se compararon los identificadores y hashes de la entrada y del archivo adjunto. Las comprobaciones corresponden a datos reales del proyecto.

![Evidencia 12. Persistencia de la base de datos y de los archivos](evidencias/12-persistencia-comprobada.png)

### Evidencia 13. Sitio accesible después de recrear los contenedores

El navegador volvió a mostrar la misma entrada, después de la prueba de persistencia.

![Evidencia 13. Sitio accesible después de recrear los contenedores](evidencias/13-sitio-despues-recrear.png)

### Evidencia 14. Verificación final de la práctica

Se comprobaron el estado de ambos servicios, el acceso HTTP, el sitio y los resultados de las pruebas.

![Evidencia 14. Verificación final de la práctica](evidencias/14-verificacion-final.png)

## 7. Comprobación de persistencia

Antes de recrear los contenedores se registraron sus identificadores, los volúmenes montados, el identificador de la entrada y los hashes SHA-256 del contenido y del archivo. Después se ejecutó:

```powershell
docker compose down
docker compose up -d --wait --wait-timeout 180
python .\scripts\ejecutar_php.py verificar-sitio.php
```

Se eliminó y volvió a crear únicamente el conjunto de contenedores del proyecto TAS6. No se utilizó `down -v`, ni `docker volume prune`, ni se detuvieron o eliminaron contenedores de otras prácticas.

| Elemento | Antes | Después | Resultado |
|---|---|---|---|
| Contenedor mysql | `ea4a572367ec` | `27b660e81138` | Identificador diferente: contenedor recreado |
| Contenedor wordpress | `8f536a07fdef` | `de41e194a281` | Identificador diferente: contenedor recreado |
| Entrada publicada | ID 6 | ID 6 | Misma entrada |
| Archivo adjunto | ID 7 | ID 7 | Mismo archivo |
| Tablas de WordPress | 12 | 12 | Conservadas |

Hash SHA-256 de la entrada, idéntico antes y después:

```text
8ed18196000996ef8c4aeb649e16b05101fc7f45d5a3cc7e5ddcfd4618fdadf1
```

Hash SHA-256 del archivo adjunto, idéntico antes y después:

```text
58982eb03c751b91ae8ad25e376906d16937fd18b31e9c854fa61701cdc525bb
```

La entrada prueba la conservación de información en MySQL. El archivo adjunto prueba la conservación de archivos en el volumen de WordPress. Los identificadores distintos de los contenedores evitan confundir esta prueba con un simple reinicio.

## 8. Resultados de verificación

| Comprobación | Resultado |
|---|---|
| dos servicios en ejecucion | Correcto |
| mysql y wordpress healthy | Correcto |
| red personalizada compartida | Correcto |
| wordpress resuelve mysql | Correcto |
| conexion mysql con usuario del sitio | Correcto |
| mysql sin puertos publicados | Correcto |
| wordpress publicado solo loopback | Correcto |
| mysql tiene volumen de datos | Correcto |
| wordpress tiene volumen de archivos | Correcto |
| instalacion wordpress completada | Correcto |
| panel administracion verificado | Correcto |
| contenedores realmente recreados | Correcto |
| mismos volumenes despues de recrear | Correcto |
| entrada y contenido persistentes | Correcto |
| archivo adjunto persistente | Correcto |
| configuracion compose valida | Correcto |
| inicio http 200 | Correcto |
| entrada http 200 con marcador | Correcto |
| archivo http 200 con hash correcto | Correcto |

## 9. Comandos principales

| Comando | Función en esta práctica |
|---|---|
| `docker compose config --quiet` | Valida la definición YAML y sus referencias. |
| `docker compose pull` | Descarga las imágenes definidas. |
| `docker compose up -d --wait` | Crea e inicia servicios y espera sus comprobaciones de salud. |
| `docker compose ps` | Muestra estado y puertos del proyecto. |
| `docker network inspect` | Permite revisar qué contenedores pertenecen a la red. |
| `docker volume ls` | Lista los volúmenes; se filtraron los del proyecto. |
| `docker compose exec` | Ejecuta una comprobación dentro de un servicio en marcha. |
| `docker compose down` | Elimina contenedores y red del proyecto; mantiene los volúmenes nombrados por defecto. |
| `docker compose stop` | Detiene los servicios conservando contenedores y volúmenes. |
| `docker compose start` | Vuelve a iniciar contenedores que se detuvieron con stop. |

Para terminar una demostración sin borrar el trabajo puede utilizarse `docker compose stop`. Para volver a crearlo conservando los datos puede utilizarse `docker compose up -d --wait`. `docker compose down -v` elimina los volúmenes del proyecto y no forma parte de la prueba realizada.

## 10. Conclusiones

La configuración permitió desplegar los dos servicios y completar la instalación de WordPress. La comunicación se realizó mediante el nombre `mysql` en la red del proyecto y con el usuario específico `wp_user`.

La prueba de recreación conservó tanto la entrada en la base como el archivo adjunto. Por ello comprobé que los volúmenes permiten sustituir contenedores sin perder esos datos, siempre que no se eliminen los volúmenes. La persistencia debe complementarse con copias de seguridad si el sitio se utiliza fuera de esta práctica.

Compose permitió expresar servicios, dependencias, red, puertos, secretos y almacenamiento en una configuración común. El despliegue corresponde a un laboratorio local; no se configuró un dominio ni HTTPS para producción.

## 11. Archivos y entrega

- [Informe en Markdown](informe.md): documento principal solicitado.
- [Informe en PDF](informe.pdf): copia para lectura.
- [Configuración Compose](docker-compose.yml), [imágenes utilizadas](imagenes.lock.json) y [scripts](scripts/).
- [Evidencias](evidencias/): capturas originales, transcripciones y resultados estructurados.
- [Guion del audio](guion_audio.md): apoyo para grabar una explicación personal de al menos 60 segundos.
- [Guía de demostración](guia_demostracion.md): pasos para volver a mostrar la práctica.

La entrega académica solicita un enlace al informe Markdown y un archivo de audio MP3 de 60 segundos o más. El guion no sustituye la grabación con la voz y palabras del estudiante. Los secretos, la contraseña de administración y los datos privados no se incluyen en los archivos publicables ni en el ZIP de entrega.

## 12. Referencias

1. Docker. *Docker Compose*. https://docs.docker.com/compose/
2. Docker Official Images. *WordPress*. https://hub.docker.com/_/wordpress
3. Docker Official Images. *MySQL*. https://hub.docker.com/_/mysql
4. Docker. *Networking in Compose*. https://docs.docker.com/compose/how-tos/networking/
5. Docker. *Control startup and shutdown order in Compose*. https://docs.docker.com/compose/how-tos/startup-order/
6. Docker. *Volumes*. https://docs.docker.com/engine/storage/volumes/
7. Docker. *Manage secrets securely in Docker Compose*. https://docs.docker.com/compose/how-tos/use-secrets/

Referencias consultadas el 30 de noviembre de 2026. Las capturas y los resultados corresponden a la ejecución local de esta práctica.
