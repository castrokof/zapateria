<?php

/*
| Valores por defecto del negocio. Todos se pueden cambiar desde
| la pantalla "Ajustes" de la aplicación (se guardan en la tabla ajustes).
*/
return [
    'nombre' => env('NEGOCIO_NOMBRE', 'Zapatería Castro'),
    'eslogan' => 'Reparación y fabricación de calzado · Más de 40 años de experiencia',
    'propietarios' => "Carlos Julio Castro Gutiérrez · C.C. 19.429.086\nMaría Leira Galeano Alvarado · C.C. 40.388.727",
    'direccion' => 'Calle 70A # 1A1 - 43, Bloque 12, Apto 102',
    'ciudad' => 'Cali',
    'telefono' => '+57 312 6036242',
    'horario' => 'Lunes a viernes y domingos de 7:00 a. m. a 7:00 p. m. (sábados cerrado)',
    'servicios' => 'Reparación y recuperación de calzado, bolsos y artículos de distintos materiales. Fabricación de calzado nuevo (deportivo o formal) con diseños y suelas personalizadas.',
    'condiciones' => 'Pasados 30 días de la fecha de entrega no se responde por trabajos no reclamados. Presente esta remisión para retirar su trabajo.',
    'hora_entrega' => '16:00',
    'dias_cerrado' => '6', // 0=domingo ... 6=sábado (separados por coma)
    'consecutivo_inicial' => '5244',
    'feed_token' => null, // se genera automáticamente
];
