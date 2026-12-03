<?php

return [
    'consola' => [
        'descripcion' => 'Crea un usuario con uno o más roles (RN-19).',
        'pedir_contrasena' => 'Contraseña del usuario (mínimo 10 caracteres)',
        'creado' => 'Usuario creado: :correo',
    ],
    'demo' => [
        'produccion' => 'Los usuarios de demostración no se pueden crear con APP_ENV=production.',
    ],
    'volumen' => [
        'fuera_de_pruebas' => 'VolumenSeeder solo corre con APP_ENV=testing.',
    ],
];
