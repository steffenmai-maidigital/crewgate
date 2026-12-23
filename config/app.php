<?php

// Zeitzone aller Zeitangaben (Oberfläche, Protokoll, E-Mails, Zeitplan). Ohne
// diese Datei rechnet Laravel in UTC, und APP_TIMEZONE bliebe ohne Wirkung.
// Alles Übrige kommt aus den Laravel-Vorgaben und der Umgebung.
// Time zone of all times (interface, log, e-mails, schedule). Without this file
// Laravel calculates in UTC and APP_TIMEZONE would have no effect. Everything
// else comes from the Laravel defaults and the environment.
$timezone = (string) env('APP_TIMEZONE', 'Europe/Berlin');

return [
    // Unbekannte Angabe: Standard statt Startfehler / unknown value: default instead of a start-up error
    'timezone' => in_array($timezone, timezone_identifiers_list(), true) ? $timezone : 'Europe/Berlin',
];
