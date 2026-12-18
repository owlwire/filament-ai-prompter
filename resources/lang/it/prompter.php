<?php

return [
    'navigation_label' => 'Assistente IA',
    'placeholder' => 'Chiedi qualsiasi cosa o digita @ per aggiungere contesto',
    'greeting' => [
        'morning' => 'Buongiorno!',
        'afternoon' => 'Buon pomeriggio!',
        'evening' => 'Buonasera!',
        'morning_name' => 'Buongiorno, :name!',
        'afternoon_name' => 'Buon pomeriggio, :name!',
        'evening_name' => 'Buonasera, :name!',
    ],
    'modes' => [
        'ask' => 'Chiedi',
        'agent' => 'Agente',
    ],
    'scope' => [
        'all' => 'Tutti i dati',
    ],
    'context_hint' => 'Per fare domande sui tuoi dati, scegli un tipo di dati o menziona un record con @.',
    'add_context' => 'Aggiungi contesto',
    'remove_context' => 'Rimuovi contesto',
    'new_conversation' => 'Nuova chat',
    'confirm_new_conversation' => [
        'heading' => 'Iniziare una nuova chat?',
        'description' => 'La conversazione attuale verrà cancellata. Potrai annullare per qualche secondo.',
        'submit' => 'Cancella conversazione',
    ],
    'conversation_cleared' => 'Chat cancellata',
    'undo' => 'Annulla',
    'send' => 'Invia',
    'searching' => 'Ricerca…',
    'no_results' => 'Nessun risultato',
    'errors' => [
        'failed' => 'L\'assistente non è riuscito a rispondere. Riprova.',
    ],
    'truncated' => 'Questa risposta è stata interrotta perché ha raggiunto il limite di lunghezza. Chiedi di continuare oppure aumenta maxTokens() nel plugin.',
    'using_tool' => 'Uso di :tool…',
];
