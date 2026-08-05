# 06 — Identidad Visual (UI)

**Tema: OSCURO — paleta extraída del logo de la barbería** (`/home/enoc/Imágenes/barberia.png`).

Esta guía es OBLIGATORIA para cualquier cambio de UI: no introducir colores
fuera de esta paleta sin actualizar este documento.

## Paleta

| Rol | Hex | Uso |
|---|---|---|
| Fondo base | `#080808` | body de todas las páginas |
| Superficie | `#181818` | tarjetas, tablas, formularios |
| Superficie 2 | `#202020` | headers de tabla, hover, slots |
| Superficie 3 | `#262626` | botones secundarios |
| Borde | `#2a2a2a` | bordes de tarjetas/tablas |
| Borde input | `#3a3a3a` | inputs y selects |
| Input fondo | `#101010` | inputs (fondo oscuro, texto claro) |
| Texto principal | `#F0F0F0` | títulos y cuerpo |
| Texto secundario | `#9a9a9a` | notas, etiquetas, th |
| Texto tenue | `#6a6a6a` | placeholders/pie |
| **Acento (azul)** | `#0898C8` | botones primarios, enlaces, activos, código de reserva |
| Acento hover | `#0AB0E8` | hover del acento |
| **Peligro (rojo)** | `#F81828` | botones de peligro, cancelar, contador |
| Peligro hover | `#FF3B48` | hover del rojo |
| Éxito | `#7BE8A9` | texto de badges/slots "ok" (sobre fondo `#0e2418`) |
| Éxito fondo | `#0e2418` | badges/slots disponibles, alertas de éxito |
| Error texto | `#FF8A90` | texto de badges/slots ocupados (sobre `#2b0d0d`) |
| Error fondo | `#2b0d0d` | badges/slots ocupados, alertas de error |

## Reglas de uso

1. **Fondo siempre `#080808`** — nada de fondos claros (blanco/gris claro).
2. **El acento azul `#0898C8` es EL color de marca**: botones primarios,
   enlaces, elemento activo del menú, foco de inputs, código de reserva.
3. **El rojo `#F81828` solo para peligro/errores**: cancelar, desactivar,
   no-show, contador de no leídas, alertas de error.
4. **Estados** (badges/slots): verde = ok/disponible/leída;
   rojo = error/ocupado/no leída destacada.
5. **Inputs oscuros**: fondo `#101010`, borde `#3a3a3a`, texto claro.
6. **Sombras** sutiles `rgba(0,0,0,0.4–0.6)` para profundidad sobre fondo negro.

## Archivos

| Archivo | Ámbito |
|---|---|
| `public/assets/css/app.css` | Sitio público (cliente) |
| `public/assets/css/panel.css` | Panel admin/barbero (login, sidebar, tablas) |

## Verificación de coherencia

```bash
# No debe quedar ningún color del tema anterior:
grep -ciE "e0a83c|1a1a2e|f5f5f5|f0f2f5" public/assets/css/*.css   # → 0 en ambos
```
