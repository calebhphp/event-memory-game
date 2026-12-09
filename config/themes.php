<?php

declare(strict_types=1);

// One entry per event. The key is also the deck name (cards.deck) and the
// CSS hook: <html data-theme="..."> picks the tokens in public/style.css.
return [
    'vertice' => [
        'label'     => 'Vértice (congresso médico)',
        'event'     => 'Congresso Vértice de Cardiologia 2027',
        'host'      => 'Estande Instituto Sístole',
        'headline'  => 'Ache os pares e relembre os cuidados com o coração',
        'pitch'     => 'Cada par encontrado abre um lembrete de saúde. Leva menos de dois minutos.',
        'rail'      => 'Lembretes abertos',
        'disclaimer' => 'Conteúdo educativo. Não substitui orientação médica.',
    ],
    'arena' => [
        'label'     => 'Arena Pop (convenção)',
        'event'     => 'Arena Pop 2027',
        'host'      => 'Estande Central da Arena',
        'headline'  => 'Ache os pares antes que o tempo acabe',
        'pitch'     => 'Cada par encontrado revela uma atração do evento. Os melhores do dia vão para o telão.',
        'rail'      => 'Atrações reveladas',
        'disclaimer' => '',
    ],
];
