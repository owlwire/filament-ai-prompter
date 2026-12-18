<?php

return [
    'navigation_label' => 'KI-Assistent',
    'placeholder' => 'Frag etwas oder tippe @, um Kontext hinzuzufügen',
    'greeting' => [
        'morning' => 'Guten Morgen!',
        'afternoon' => 'Guten Tag!',
        'evening' => 'Guten Abend!',
        'morning_name' => 'Guten Morgen, :name!',
        'afternoon_name' => 'Guten Tag, :name!',
        'evening_name' => 'Guten Abend, :name!',
    ],
    'modes' => [
        'ask' => 'Fragen',
        'agent' => 'Agent',
    ],
    'scope' => [
        'all' => 'Alle Daten',
    ],
    'context_hint' => 'Um Fragen zu deinen Daten zu stellen, wähle einen Datentyp oder erwähne einen Datensatz mit @.',
    'add_context' => 'Kontext hinzufügen',
    'remove_context' => 'Kontext entfernen',
    'new_conversation' => 'Neuer Chat',
    'confirm_new_conversation' => [
        'heading' => 'Neuen Chat starten?',
        'description' => 'Der aktuelle Chat wird gelöscht. Du kannst das danach einige Sekunden lang rückgängig machen.',
        'submit' => 'Chat löschen',
    ],
    'conversation_cleared' => 'Chat gelöscht',
    'undo' => 'Rückgängig',
    'send' => 'Senden',
    'searching' => 'Suche…',
    'no_results' => 'Keine Ergebnisse',
    'errors' => [
        'failed' => 'Der Assistent konnte nicht antworten. Bitte versuche es erneut.',
    ],
    'truncated' => 'Diese Antwort wurde gekürzt, weil sie die Längenbegrenzung erreicht hat. Bitte um eine Fortsetzung oder erhöhe maxTokens() im Plugin.',
    'using_tool' => 'Verwende :tool…',
];
