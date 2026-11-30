# Guía para demostrar la práctica TAS6

## Abrir el sitio que ya quedó instalado

1. Inicia Docker Desktop y espera a que su motor esté disponible.
2. Abre PowerShell en la carpeta de la práctica.
3. Ejecuta:

```powershell
cd C:\Users\pablo\practica_wordpress_compose_semana6
docker compose up -d --wait --wait-timeout 180
docker compose ps
```

4. Abre [WordPress](http://localhost:8086/) y la [entrada de prueba](http://localhost:8086/?p=6).
5. Abre el [panel de administración](http://localhost:8086/wp-admin/). El usuario es `pablo_ortega`; consulta la contraseña en el archivo privado `.local/acceso_wordpress.txt`.
6. Muestra `docker-compose.yml` y explica la red, la conexión `mysql:3306` y los volúmenes.

El sitio es local. El enlace entregable al profesor corresponde al informe y sus capturas, no a localhost.

## Explicación breve

“Definí dos servicios con Compose. WordPress sirve la aplicación y MySQL almacena su información. Se encuentran mediante una red de Docker. Utilicé volúmenes distintos para la base y para los archivos. Después recreé ambos contenedores y comprobé que una entrada y un archivo seguían presentes.”

## Comprobar el sitio desde la terminal

```powershell
python .\scripts\ejecutar_php.py verificar-sitio.php
docker volume ls --filter label=com.docker.compose.project=tas6-wordpress-pablo
docker network inspect tas6-wordpress-pablo_red_wordpress
```

El script PHP consulta la base con la configuración de WordPress y muestra versiones, usuario, resolución del nombre mysql y las evidencias persistentes. No imprime contraseñas.

## Detener al terminar

```powershell
docker compose stop
```

Para iniciar de nuevo puede usarse `docker compose start` o `docker compose up -d --wait`.

## Si debes recrear para mostrar la persistencia

Guarda primero tus cambios. Estos comandos afectan solo al proyecto de esta carpeta:

```powershell
docker compose down
docker compose up -d --wait --wait-timeout 180
python .\scripts\ejecutar_php.py verificar-sitio.php
```

Utiliza `down` **sin `-v`** para conservar los volúmenes. Cambiar las contraseñas de inicialización no modifica automáticamente las cuentas de una base ya creada.
