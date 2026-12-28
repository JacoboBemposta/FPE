<?php

// En el servidor viven en /opt/redfpe-agentes, fuera de la web: ahí se guardan también los documentos.
// Agentes de material didáctico (agentes/). Se ejecutan en el servidor; el modelo está en otro equipo, conectado por SSH.
return [
    'carpeta' => env('AGENTES_CARPETA', '/opt/redfpe-agentes'),
    'python' => env('AGENTES_PYTHON', '/opt/redfpe-agentes/.venv/bin/python'),
    'ollama' => env('AGENTES_OLLAMA', 'http://127.0.0.1:11435'),
];
