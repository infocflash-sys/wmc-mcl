<?php

/*
|--------------------------------------------------------------------------
| PENDIENTES DE PRODUCCION: funciones y herramientas de la plataforma de referencia (MCL) que aun no estan aqui
|--------------------------------------------------------------------------
| Lista que se muestra en un emergente al ingresar al panel (hasta tocar "Aceptar"). Pedido del usuario 2026-12-23: tenerla
| siempre actualizada y a la vista. Se mantiene editando ESTE archivo: al terminar un punto se quita de la lista, y al
| refrescar la copia de produccion se cambian las dos fechas. Origen: wms/AGENTES_DETALLE_106_FUNCIONES.md. Fuera de la
| lista, por pedido: seguridad y cuentas (no es operativo).
*/
return [
    // Ultima actualizacion de datos traida desde produccion (hora Argentina) y, si fue parcial, cuanto alcanzo.
    'actualizacion' => [
        'ultima' => '24/12/2026 06:00',
        'nota' => 'completa: 165 de 165 colecciones',
    ],
    'revisado' => '24/12/2026',
    'items' => [
        'Lectura de documentos con IA: AWB (agente, piezas, peso cobrable, mercancía peligrosa, baterías), Pallet Tag, manifiesto de mercancía peligrosa, Warehouse Receipt y verificación del peso cobrable.',
        'Lectura de facturas con IA: K9 (Phantom) contra lo pedido y los certificados, con reclamo; transporte (GEO & P Trucking y C.O. Transportation) validada y conciliada con tarifas.',
        'Sincronización horaria con las planillas de Google Sheets de los clientes (crea vuelos, mueve guías, actualiza ETD, piezas y peso).',
        'Cruce nocturno planilla del cliente contra cargos de facturación.',
        'Seguimiento de carga entrante en 8 aerolíneas (Atlas, Turkish, DHL, Silk Way, Cathay, Cargolux, China Airlines, Air China).',
        'Planilla del transportista: guías de ±7 días y alertas de último día libre.',
        'Paso de carga de Airfreight a Avianca para clientes híbridos (IVI, Express Line), con espejo de órdenes de entrega, tracking y PDF consolidado.',
        'Inventario de guías de Avianca (inv_guias) y copia híbrida Express Line / IVI al tablero; estado manual de guía (el tablero de bodega de Airfreight ya está hecho).',
        'Mover datos de bodega (recepciones, ULD) al cambiar guías de vuelo, con registro de auditoría.',
        'Screening por correo (K9 Phantom y Avianca): confirmar alcance; mail [URGENT], pedido diario de certificado, corrida de prueba, reproceso y alta manual con vista previa.',
        'K9 y camiones: envío del plan a Phantom y al proveedor de camiones, alerta de las 21:00, llegada del chofer por QR, avisos de camión sin llegar, horario real de choferes y KPI diario de transporte.',
        'KPI y costo por kg: hoy se muestra la foto histórica de MCL, pero no se recalcula. Costos necesita las horas del personal (hp_*, datos salariales: requiere tu autorización) y tiempos por guía necesita definir qué evento marca cada hora (inicio de armado, salida, llegada).',
        'Avisos y mails programados: almacenaje por vencer, aviso diario de vuelos compartidos, reporte de split y frases nuevas de pick up (todos con correo: necesitan los datos de SMTP).',
        'API para clientes (Merflex, IVI): GET y POST de bookings con clave de API (integración, va al final).',
        'Horas y productividad del personal (hp_*): fichaje con geocerca, correcciones, cierre de semana y pallets con tarifa congelada. Requiere autorización por datos salariales.',
        'Respaldo diario de la base.',
        'Cron del hosting para las tareas programadas (se crea en cPanel).',
    ],
];
