<?php
return [
    'dsn'           => 'mysql:host=localhost;port=3309;dbname=proflow_v2',
    'username'      => 'root',
    'password'      => '',
    'charset'       => 'utf8mb4',
    'class'         => 'yii\db\Connection',
    'tablePrefix'   => '',
    'enableSchemaCache' => false,
    'schemaCacheDuration' => 3600,
    'schemaCache'   => 'cache',
    'attributes'    => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ],
    'on afterOpen' => function ($event) {
        $event->sender->createCommand("SET time_zone = '+00:00'")->execute();
    },
];
