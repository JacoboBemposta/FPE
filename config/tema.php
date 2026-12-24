<?php

/*
| Tema navideño: se muestra hasta esta fecha (no incluida, hora de Madrid) y
| después la web vuelve sola a su diseño habitual. Vacío = desactivado.
*/

return [
    'navidad_hasta' => env('NAVIDAD_HASTA', '2027-01-07'),
];
