# crossmark
#### Plugin Crossmark para OJS

Crossmark es un servicio de Crossref que indica a los lectores si un artículo sigue vigente o si, desde su publicación, ha recibido una corrección, una retractación u otra actualización. El lector pulsa el botón Crossmark en la página del artículo y Crossref le muestra su estado actual.

* [Crossmark](https://www.crossref.org/services/crossmark/)
* [Participar en Crossmark](https://www.crossref.org/documentation/crossmark/participating-in-crossmark/)


## Funcionalidades:
* Botón Crossmark en la página del artículo, con el widget oficial de Crossref.
* Pestaña **Crossmark** en el flujo editorial para indicar qué obras actualiza un aviso (corrección, retractación, expresión de preocupación...).
* Datos de Crossmark en el depósito de DOI a Crossref.
* Aviso cuando Crossref tiene actualizaciones del DOI que no están en OJS, con opción de importarlas.
* Lista pública de actualizaciones en la página de política de la revista (opcional).

## Antes de empezar
* La revista necesita una página con su política de correcciones y retractaciones, con su propio DOI registrado en Crossref: el **DOI de la política**.
* El plugin de Crossref debe estar activo y configurado.

## Instalación
1. Descarga el `.tar.gz` de tu versión de OJS en la página de [versiones](https://github.com/Glaux-PA/crossmark/releases).
2. Súbelo en *Ajustes > Sitio web > Módulos > Cargar un nuevo módulo*.
3. Actívalo en *Módulos genéricos*.

Para actualizar, usa **Actualizar módulo** en la misma lista. Los datos se conservan.

| OJS | Rama | Versión |
|---|---|---|
| 3.5 | `stable-3_5_0` | 2.0.0.0 |
| 3.4 | `stable-3_4_0` | 1.2.0.0 |
| 3.3 | `stable-3_3_0` | 1.1.0.0 |

## Ajustes
En *Módulos genéricos > Crossmark > Ajustes*:
* **DOI de la política**: obligatorio. Sin él, el plugin no hace nada.
* **Ubicación del botón**: bajo el título (por defecto, la que recomienda Crossref), junto al DOI, en la barra lateral o en la columna principal.
* **Dominio**: dominio de la web de la revista, p. ej. `revista.ejemplo.es`.
* **Ruta de la página de política**: si se indica, la lista de actualizaciones se añade al final de esa página. Puede ser una página personalizada (*Sitio web > Configuración > Navegación*) o de Static Pages.
* **Volver a depositar**: los DOI ya registrados no llevan los datos de Crossmark hasta que se vuelven a depositar. Hazlo al activar el plugin y siempre que cambies el DOI de la política o el dominio. En OJS 3.4 y 3.5, una casilla los marca como pendientes de actualizar.

## Uso
1. Publica la corrección, retractación, etc. como un envío propio: el **aviso**.
2. En el aviso, ve a **Publicación > Crossmark**.
3. Pulsa **Añadir actualización** por cada obra afectada: tipo, DOI y fecha.
4. Pulsa **Guardar**.
5. Deposita el DOI del aviso como siempre. El botón Crossmark de las obras afectadas mostrará la actualización.

La pestaña la ven los gestores y los editores asignados al envío. Funciona también en avisos ya publicados; en OJS 3.4 y 3.5, al cambiar sus actualizaciones el DOI pasa a pendiente de actualizar.

![Botón Crossmark en la página del artículo](img/button.png)

El plugin no añade el botón a los PDF. Inclúyelo al maquetarlos, enlazado a `https://crossmark.crossref.org/dialog/?doi=<DOI>&domain=pdf`.

## Privacidad
El botón Crossmark carga su script desde Crossref, así que el navegador de los lectores se conecta a Crossref en la página del artículo. La pestaña Crossmark también consulta el DOI en la API de Crossref desde el navegador del editor.

## Desarrollo (OJS 3.5)
La pestaña es un componente Vue en `resources/js`. Para compilarlo:

```bash
npm install
npm run build
```

Los ficheros compilados ya van incluidos, así que no hace falta para instalar el plugin.

## Autor

<a href="https://glaux.es"><img src="img/glaux.svg" alt="Glaux Publicaciones Académicas" width="150"></a>

Desarrollado por [Glaux Publicaciones Académicas, S.L.](https://glaux.es)  
Contacto: info@glaux.es

## Licencia

Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.  
Este plugin se distribuye bajo la GNU GPL v3. Véase el archivo [LICENSE](LICENSE) para los términos completos.
