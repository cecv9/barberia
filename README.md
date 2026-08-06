# El Patrón Barbershop

Sistema de agendamiento de citas (PHP 8.4, DDD, MariaDB).

## Documentación

Toda la documentación viva está en:

**[`Sistema_documentacion/`](Sistema_documentacion/README.md)**

| Documento | Contenido |
|---|---|
| [00 Visión](Sistema_documentacion/00-vision-general.md) | Qué es, actores, stack |
| [01 Arquitectura](Sistema_documentacion/01-arquitectura.md) | DDD, contextos, eventos |
| [02 Base de datos](Sistema_documentacion/02-base-de-datos.md) | 10 tablas |
| [03 Reglas de negocio](Sistema_documentacion/03-reglas-de-negocio.md) | 21 reglas |
| [04 Cómo arrancar](Sistema_documentacion/04-como-arrancar.md) | Servidor, seed, URLs |
| [06 Identidad visual](Sistema_documentacion/06-identidad-visual.md) | Marca, paleta, UI |
| [07 Seguridad](Sistema_documentacion/07-seguridad-correcciones.md) | Correcciones y checklist |
| [10 UI + accesos](Sistema_documentacion/10-redisenio-ui-y-seguridad-accesos.md) | Rediseño El Patrón y login staff |

## Acceso local

```
http://barberia.local/                 # Landing
http://barberia.local/login            # Cliente
http://barberia.local/panel/login      # Staff (no enlazado en la web pública)
```

Credenciales de desarrollo: ver `Sistema_documentacion/04-como-arrancar.md`.
