<?php

// En el servidor viven en /opt/redfpe-agentes, fuera de la web: ahí se guardan también los documentos.
// Agentes de material didáctico (agentes/). Se ejecutan en el servidor; el modelo está en otro equipo, conectado por SSH.
return [
    'carpeta' => env('AGENTES_CARPETA', '/opt/redfpe-agentes'),
    'python' => env('AGENTES_PYTHON', '/opt/redfpe-agentes/.venv/bin/python'),
    // Al abrirlo, también pueden pedir material las academias y los docentes con el correo verificado. Cerrado, solo el administrador.
    'abierto' => (bool) env('AGENTES_ABIERTO', false),
    'maximo_pendientes' => (int) env('AGENTES_MAXIMO_PENDIENTES', 2), // con tantas solicitudes en espera, o tantos cursos sin terminar, no se admiten más: tampoco del administrador
    'revision' => (bool) env('AGENTES_REVISION', true), // false: el modelo local no revisa los manuales; se revisan después, aparte
    'cobertura' => (bool) env('AGENTES_COBERTURA', true), // false: tampoco comprueba, tema a tema, que esté todo el programa del BOE
    'ollama' => env('AGENTES_OLLAMA', 'http://127.0.0.1:11435'),
];
