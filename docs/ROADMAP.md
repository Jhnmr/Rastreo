# Hoja de ruta

Plan de transportistas acordado con Daniel. Se marca cada punto al terminarlo.

- [x] Etapa 11 · Seguimiento con código, prueba de entrega (foto, firma), entregas fallidas, WhatsApp, API y
  webhook para la tienda, equipo con roles
- [x] Conectar la tienda (`Jhnmr/Store`): mandar cada pedido a Rastreo y mostrar su enlace de seguimiento
- [x] Etapa 12 · Ficha del transportista (licencias, vehículo, marchamo, RTV, seguro, documentos con
  vencimiento), zonas y asignación automática o manual, ruta del día, ubicación cada 30–60 s y mapa
  (OpenStreetMap) para administradores
- [x] Etapa 13 · Pago al transportista (por entrega, kilómetro y zona), cierre de caja del día, gastos con
  reembolso, reportes por transportista (PDF y Excel) y calificación del cliente
- [x] Etapa 14 · Reembolsos y devoluciones con reglas automáticas, guías y páginas de ayuda
- [x] Probar en local con Docker y un solo comando, conectado con la tienda (`./probar-local.sh`)
- [x] App instalable (PWA) para el personal y demo pública gratuita con un envío de muestra (`docs/DEMO.md`)

## Pendiente para más adelante

- Recuperar contraseña por correo (hoy la crea el administrador)
- Reintentos automáticos del webhook cuando el hosting permita una cola de trabajos
