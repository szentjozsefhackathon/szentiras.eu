<?php

return [
    'defaultTranslationAbbrev' => env("DEFAULT_TRANSLATION_ABBREV", "SZIT"),
    'translationAbbrevRegex' => env("TRANSLATION_ABBREV_REGEX", "KNB|SZIT|UF|KG|BD|RUF|STL|KAL|knb|szit|uf|kg|bd|ruf|stl|kal"),
    'enabledTranslations' => preg_split("/, ?/", env("ENABLED_TRANSLATIONS", "1,3,4,5,6,7,9")),
    'audioDirectory' => env("AUDIO_DIRECTORY", 'hang'),
    'sourceDirectory' => '/tmp',
    'facebookAppId' => '679257202109581',
    'sphinxSearchLimit' => env("APP_SPHINX_SEARCH_LIMIT", 1000),
    'logLevel' => env("LOG_LEVEL", 'debug'),
    'sphinxIndexerTrigger' => env("APP_SPHINX_INDEXER_TRIGGER", "/opt/sphinx/trigger/indexer"),
    'sphinxHost' => env('SPHINX_HOST', 'sphinx'),
    'sphinxPort' => env('SPHINX_PORT', 9306),
    'googleAppName' => 'szentiras-hu',
    'googleApiKey' => env('GOOGLE_API_KEY'),
    'googleCalendarId' => 'katolikus.hu@gmail.com',
    'ai' => [
        'embeddingModel' => env("APP_EMBEDDING_MODEL", 'text-embedding-3-large'),
        'embeddingDimensions' => env("APP_EMBEDDING_DIMENSIONS", 512),
        'unregisteredSearchLimit' => env("APP_UNREGISTERED_SEARCH_LIMIT", -1),
    ],
    'brand' => [
        'domain' => env("APP_BRAND_DOMAIN", 'szentiras.eu')
    ],
    'youtubeUrl' => 'https://www.youtube.com/@szentiraseu',
    'discordInviteUrl' => env('DISCORD_INVITE_URL', ''),
];
