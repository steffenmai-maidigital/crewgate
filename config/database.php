<?php

return [
    'connections' => [
        // SQLite für mehrere gleichzeitige Benutzer: IMMEDIATE holt die
        // Schreibsperre schon zu Beginn der Transaktion, damit Lesen und Schreiben
        // zusammengehören (Hash-Kette des Protokolls, Quittieren); busy_timeout
        // wartet statt „database is locked“.
        // SQLite for several simultaneous users: IMMEDIATE takes the write lock at
        // the start of the transaction so that reading and writing belong together
        // (hash chain of the log, acknowledging); busy_timeout waits instead of
        // "database is locked".
        'sqlite' => [
            'driver'                  => 'sqlite',
            'url'                     => env('DB_URL'),
            'database'                => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix'                  => '',
            'prefix_indexes'          => null,
            // Keine Werte (Namen, Angaben) in Fehlermeldungen und damit im Anwendungsprotokoll
            // No values (names, details) in error messages and thus in the application log
            'mask_bindings_in_exception_messages' => true,
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout'            => 10000,
            'journal_mode'            => null,
            'synchronous'             => null,
            'transaction_mode'        => 'IMMEDIATE',
            // Gelöschte Angaben in der Datei überschreiben, statt nur den Platz freizugeben
            // Overwrite deleted details in the file instead of only releasing the space
            'pragmas'                 => ['secure_delete' => 'ON'],
        ],
    ],
];
