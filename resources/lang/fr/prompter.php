<?php

return [
    'navigation_label' => 'Assistant IA',
    'placeholder' => 'Posez une question ou tapez @ pour ajouter du contexte',
    'greeting' => [
        'morning' => 'Bonjour !',
        'afternoon' => 'Bon après-midi !',
        'evening' => 'Bonsoir !',
        'morning_name' => 'Bonjour, :name !',
        'afternoon_name' => 'Bon après-midi, :name !',
        'evening_name' => 'Bonsoir, :name !',
    ],
    'modes' => [
        'ask' => 'Demander',
        'agent' => 'Agent',
    ],
    'scope' => [
        'all' => 'Toutes les données',
    ],
    'context_hint' => 'Pour poser une question sur vos données, choisissez un type de données ou mentionnez un enregistrement avec @.',
    'add_context' => 'Ajouter du contexte',
    'remove_context' => 'Retirer le contexte',
    'new_conversation' => 'Nouvelle discussion',
    'confirm_new_conversation' => [
        'heading' => 'Commencer une nouvelle discussion ?',
        'description' => 'La discussion actuelle sera effacée. Vous pourrez annuler pendant quelques secondes.',
        'submit' => 'Effacer la discussion',
    ],
    'conversation_cleared' => 'Discussion effacée',
    'undo' => 'Annuler',
    'send' => 'Envoyer',
    'searching' => 'Recherche…',
    'no_results' => 'Aucun résultat',
    'errors' => [
        'failed' => 'L\'assistant n\'a pas pu répondre. Veuillez réessayer.',
    ],
    'truncated' => 'Cette réponse a été coupée car elle a atteint la limite de longueur. Demandez la suite, ou augmentez maxTokens() dans le plugin.',
    'using_tool' => 'Utilisation de :tool…',
];
