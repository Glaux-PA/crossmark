# Plugin Crossmark para OJS 3.3

Añade el botón Crossmark en las páginas de artículo y gestiona el bloque `<crossmark>` en el XML de depósito a Crossref.

---

## Antes de empezar

Crossref exige que la revista tenga una página de política publicada en su web que explique cómo gestiona las correcciones, retractaciones y retiradas. Esa página debe tener un DOI propio registrado en Crossref. Si aún no existe, hay que crearla, publicarla y registrarla en Crossref antes de activar el plugin. El DOI que se le asigna es el que se introduce en los ajustes como DOI de la política.

Más información: crossref.org/documentation/crossmark/participating-in-crossmark/

El plugin **Crossref Export/Registration** debe estar instalado y configurado.

---

## Instalación

1. Copia la carpeta `crossmark` dentro de `plugins/generic/` en el servidor OJS.
2. Ve a **Sitio Web** &gt; **Módulos** &gt; **Módulos instalados** &gt; **Módulos genéricos** y activa **Crossmark**.

---

## Activación y configuración

Activa el plugin en **Sitio Web**, **Módulos**, **Módulos instalados, Módulos genéricos** y abre sus **Ajustes**.

![Formulario de ajustes](img/settings_es.png)

- **DOI de la política** - el DOI de la página de política registrada en Crossref.
- **Dominio** - el dominio de la revista tal como está registrado en Crossref.

---

## Botón en la página del artículo

Con el plugin activo y el DOI de la política configurado, el botón aparece automáticamente en todos los artículos con DOI.

![Botón Crossmark en la página del artículo](img/button.png)

---

## Registrar correcciones y retractaciones

En el flujo editorial de cada artículo, entra en la pestaña **Publicación** y luego en **Crossmark**. Añade una fila por cada artículo anterior al que afecta esta publicación.

![Pestaña Crossmark con actualizaciones](img/tab_es.png)

Los datos se depositan en Crossref en el siguiente envío desde el plugin de exportación Crossref, no de forma automática.

Si la revista ya tenía datos Crossmark en Crossref para ese artículo, al abrir la pestaña aparecerá un aviso para importarlos antes de guardar.

---

## Compatibilidad

OJS 3.3.x.

---

## Autor

<a href="https://glaux.es"><img src="img/glaux.svg" alt="Glaux Publicaciones Académicas" width="150"></a>

Desarrollado por [Glaux Publicaciones Académicas, S.L.](https://glaux.es)  
Contacto: info@glaux.es

---

## Licencia

Copyright (c) 2026 Glaux Publicaciones Académicas, S.L.  
Distribuido bajo la GNU GPL v3. Véase el archivo LICENSE para los términos completos.
