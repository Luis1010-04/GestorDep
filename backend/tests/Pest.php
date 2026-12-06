<?php

use Tests\TestCase;

require_once __DIR__.'/Ayudantes/EsquemaDePrueba.php';
require_once __DIR__.'/Ayudantes/SesionesDePrueba.php';
require_once __DIR__.'/Ayudantes/MundoDeJugadores.php';
require_once __DIR__.'/Ayudantes/MundoDeDocentes.php';
require_once __DIR__.'/Ayudantes/MundoDeCompetencia.php';
require_once __DIR__.'/Ayudantes/MundoDeRendimiento.php';
require_once __DIR__.'/Ayudantes/MundoDeSalud.php';
require_once __DIR__.'/Ayudantes/MundoDeCondicionFisica.php';
require_once __DIR__.'/Ayudantes/DeteccionDeConsultasDeJugadores.php';
require_once __DIR__.'/Ayudantes/DominioDePrueba.php';
require_once __DIR__.'/Ayudantes/MundoDeAlertas.php';
require_once __DIR__.'/Ayudantes/MundoDeGraficos.php';
require_once __DIR__.'/Ayudantes/MundoParaConvocar.php';
require_once __DIR__.'/Ayudantes/TransaccionConcurrente.php';
require_once __DIR__.'/Ayudantes/UsuarioWebDePrueba.php';

pest()->extend(TestCase::class)->in('Feature', 'Arch', 'Integration');
