<?php

declare(strict_types=1);

// One entry per event. The key is also the deck name (cards.deck) and the
// CSS hook: <html data-theme="..."> picks the tokens in public/style.css.
return [
    'aurora' => [
        'label'     => 'Aurora (simpósio médico)',
        'event'     => 'Simpósio Aurora de Dermatologia 2027',
        'host'      => 'Estande Laboratório Lúmen',
        'headline'  => 'Ache os pares e relembre os cuidados com a pele',
        'pitch'     => 'Cada par encontrado abre um lembrete de cuidado diário. Leva menos de dois minutos.',
        'rail'      => 'Lembretes abertos',
        'disclaimer' => 'Conteúdo educativo. Não substitui a consulta com dermatologista.',
    ],
    'pixel' => [
        'label'     => 'Pixel Play (feira de jogos)',
        'event'     => 'Pixel Play Festival 2027',
        'host'      => 'Arcade da Praça Central',
        'headline'  => 'Ache os pares antes do fim de jogo',
        'pitch'     => 'Cada par libera uma atração da feira. Os melhores do dia entram no placar.',
        'rail'      => 'Atrações liberadas',
        'disclaimer' => '',
    ],
];
