<?php
require_once dirname(__DIR__) . '/models/Models.php';
require_once dirname(__DIR__) . '/models/ExtraModels.php';

return [
    'id' => 'proflow',
    'name' => 'ProFlow',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
        '@uploads' => dirname(__DIR__) . '/web/uploads',
    ],
    'timeZone' => 'Asia/Kolkata',
    'language' => 'en-US',

    'components' => [
        'request' => [
            'cookieValidationKey' => 'ProFlow-SecureKey-2025-Change-This',
            'baseUrl' => '',
            'parsers' => [
                'application/json' => 'yii\web\JsonParser',
            ],
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => 'app\models\User',
            'enableAutoLogin' => true,
            'loginUrl' => ['/site/login'],
            'identityCookie' => ['name' => '_proflowIdentity', 'httpOnly' => true],
        ],
        'session' => [
            'name' => 'proflow_session',
            'timeout' => 86400,
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                    'logFile' => '@runtime/logs/app.log',
                ],
            ],
        ],
        'db' => require __DIR__ . '/db.php',
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                '' => 'site/index',
                'login' => 'site/login',
                'logout' => 'site/logout',
                'project/select' => 'site/select-project',
                'oo-api/<path:.*>' => 'requirement/default/proxy-onlyoffice',
                '<controller:\w+>/<action:\w+>' => '<controller>/<action>',
                '<controller:\w+>/<action:\w+>/<id:\d+>' => '<controller>/<action>',
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => [
            'class' => 'yii\swiftmailer\Mailer',
            'useFileTransport' => true,
        ],
        'formatter' => [
            'dateFormat' => 'dd-MM-yyyy',
            'datetimeFormat' => 'dd-MM-yyyy HH:mm',
            'timeZone' => 'Asia/Kolkata',
            'defaultTimeZone' => 'UTC',
        ],
        'authManager' => [
            'class' => 'yii\rbac\DbManager',
            'itemTable'       => '{{%auth_item}}',
            'itemChildTable'  => '{{%auth_item_child}}',
            'assignmentTable' => '{{%auth_assignment}}',
            'ruleTable'       => '{{%auth_rule}}',
        ],
        'assetManager' => [
            'appendTimestamp' => true,
            'bundles' => [
                'yii\bootstrap5\BootstrapAsset' => [
                    'sourcePath' => null,
                    'css' => [],
                    'js' => [],
                ],
                'yii\bootstrap5\BootstrapPluginAsset' => [
                    'sourcePath' => null,
                    'css' => [],
                    'js' => [],
                ],
            ],
        ],
    ],

    'modules' => [
        'requirement' => [
            'class' => 'app\modules\requirement\Module',
        ],
        'design' => [
            'class' => 'app\modules\design\Module',
        ],
        'development' => [
            'class' => 'app\modules\development\Module',
        ],
        'testing' => [
            'class' => 'app\modules\testing\Module',
        ],
        'deployment' => [
            'class' => 'app\modules\deployment\Module',
        ],
        'maintenance' => [
            'class' => 'app\modules\maintenance\Module',
        ],
        'admin' => [
            'class' => 'app\modules\admin\Module',
        ],
        'report' => [
            'class' => 'app\modules\report\Module',
        ],
    ],

    'params' => require __DIR__ . '/params.php',
];
