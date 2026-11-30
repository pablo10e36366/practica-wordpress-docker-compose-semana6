# TAS6 — WordPress y MySQL con Docker Compose

Práctica de Tendencias Tecnológicas, semana 6. Pablo Ortega, cuarto semestre, Instituto Sudamericano. Ejecutada el 30 de noviembre de 2026.

- **[Leer el informe Markdown](informe.md)**
- [Informe PDF](informe.pdf)
- [Capturas y resultados](evidencias/)
- [Guía para demostrar la práctica](guia_demostracion.md)
- [Guion para grabar el audio personal](guion_audio.md)

## Configuración

Dos servicios: WordPress con PHP y Apache, y MySQL 8.4. Comparten una red bridge declarada en Compose y tienen volúmenes independientes. WordPress se publica únicamente en `127.0.0.1:8086`. MySQL no publica puertos en el anfitrión.

Los digests de las imágenes de la ejecución se registran en [imagenes.lock.json](imagenes.lock.json). Las versiones efectivamente ejecutadas y las pruebas de persistencia están documentadas en el informe.

## Reproducir en otro equipo

Requisitos: Docker con contenedores Linux y Docker Compose. El script de preparación utiliza PowerShell; Python solo se necesita para las comprobaciones opcionales incluidas.

```powershell
cd ruta\de\esta\carpeta
.\scripts\preparar_secretos.ps1
docker compose config --quiet
docker compose up -d --wait --wait-timeout 180
```

Abre http://localhost:8086/ y completa el instalador con tus propios datos de administrador. La publicación no contiene los secretos ni la base de datos del equipo original. En una primera instalación, Compose descarga las imágenes y MySQL puede tardar en inicializarse.

Para reproducir el contenido de demostración después de instalar:

```powershell
python .\scripts\ejecutar_php.py crear-contenido.php
python .\scripts\ejecutar_php.py verificar-sitio.php
```

Los identificadores de las entradas pueden variar en una instalación nueva. El script muestra las direcciones creadas.

## Equipo original de la práctica

El sitio instalado se abre en http://localhost:8086/ y el panel en http://localhost:8086/wp-admin/. El acceso del administrador se conserva únicamente en `.local/acceso_wordpress.txt`, excluido de Git. Esa carpeta debe permanecer privada.

## Conservar el trabajo

`docker compose stop` detiene los servicios. `docker compose down` elimina los contenedores y la red, manteniendo los volúmenes nombrados por defecto. **Añadir `-v` elimina los volúmenes del proyecto y sus datos.** La persistencia no reemplaza las copias de seguridad.

## Entrega académica

La actividad solicita el enlace del informe Markdown y un audio MP3 de 60 segundos o más con las palabras del estudiante. El guion incluido sirve de apoyo: **la grabación personal queda a cargo del estudiante**.
