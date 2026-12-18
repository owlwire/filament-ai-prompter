<?php

return [
    'navigation_label' => 'AI-assistent',
    'placeholder' => 'Stel een vraag of typ @ om context toe te voegen',
    'greeting' => [
        'morning' => 'Goedemorgen!',
        'afternoon' => 'Goedemiddag!',
        'evening' => 'Goedenavond!',
        'morning_name' => 'Goedemorgen, :name!',
        'afternoon_name' => 'Goedemiddag, :name!',
        'evening_name' => 'Goedenavond, :name!',
    ],
    'modes' => [
        'ask' => 'Vragen',
        'agent' => 'Agent',
    ],
    'scope' => [
        'all' => 'Alle gegevens',
    ],
    'context_hint' => 'Kies een gegevenstype of vermeld een record met @ om vragen over je gegevens te stellen.',
    'add_context' => 'Context toevoegen',
    'remove_context' => 'Context verwijderen',
    'new_conversation' => 'Nieuwe chat',
    'confirm_new_conversation' => [
        'heading' => 'Nieuwe chat starten?',
        'description' => 'Het huidige gesprek wordt gewist. Je kunt dit daarna een paar seconden ongedaan maken.',
        'submit' => 'Gesprek wissen',
    ],
    'conversation_cleared' => 'Chat gewist',
    'undo' => 'Ongedaan maken',
    'send' => 'Verzenden',
    'searching' => 'Zoeken…',
    'no_results' => 'Geen resultaten',
    'errors' => [
        'failed' => 'De assistent kon niet antwoorden. Probeer het opnieuw.',
    ],
    'truncated' => 'Dit antwoord is afgekapt omdat het de lengtelimiet bereikte. Vraag om verder te gaan, of verhoog maxTokens() in de plugin.',
    'using_tool' => ':tool gebruiken…',
];
