# Agente-ia
## Trabajo del equipo dinamita

## Aplicación web (Laravel)
Este repositorio contiene la aplicación Laravel del proyecto, junto con los workflows de n8n.

Para levantarla en local:
1. `composer install` y `npm install`
2. Copiar `.env.example` a `.env` y ejecutar `php artisan key:generate`
3. `php artisan migrate --seed`
4. `composer run dev`

## Workflow preliminar de n8n
Pasos para importar el workflow:
1. Descargar `Agente.json`
2. Entrar a n8n
3. Crear un workflow
4. Hacer click en `...` y elegir la opción de `importar`.
5. Elegir la opcion `importar por archivo`
6. Navegar hasta el archivo `Agente.json`
