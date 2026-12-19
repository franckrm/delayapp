<?php

// Só o que difere do padrão do pacote: o kit usa `pages` em minúsculas.
return [
    'testing' => [
        'ensure_pages_exist' => true,
        'page_paths' => [resource_path('js/pages')],
        'page_extensions' => ['tsx'],
    ],
];
