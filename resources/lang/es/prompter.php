<?php

return [
    'navigation_label' => 'Asistente IA',
    'placeholder' => 'Pregunta lo que quieras o escribe @ para añadir contexto',
    'greeting' => [
        'morning' => '¡Buenos días!',
        'afternoon' => '¡Buenas tardes!',
        'evening' => '¡Buenas noches!',
        'morning_name' => '¡Buenos días, :name!',
        'afternoon_name' => '¡Buenas tardes, :name!',
        'evening_name' => '¡Buenas noches, :name!',
    ],
    'modes' => [
        'ask' => 'Preguntar',
        'agent' => 'Agente',
    ],
    'scope' => [
        'all' => 'Todos los datos',
    ],
    'context_hint' => 'Para preguntar sobre tus datos, elige un tipo de datos o menciona un registro con @.',
    'add_context' => 'Añadir contexto',
    'remove_context' => 'Quitar contexto',
    'new_conversation' => 'Nuevo chat',
    'confirm_new_conversation' => [
        'heading' => '¿Empezar un nuevo chat?',
        'description' => 'La conversación actual se borrará. Podrás deshacerlo durante unos segundos.',
        'submit' => 'Borrar conversación',
    ],
    'conversation_cleared' => 'Conversación borrada',
    'undo' => 'Deshacer',
    'send' => 'Enviar',
    'searching' => 'Buscando…',
    'no_results' => 'Sin resultados',
    'errors' => [
        'failed' => 'El asistente no ha podido responder. Inténtalo de nuevo.',
    ],
    'truncated' => 'Esta respuesta se cortó porque alcanzó el límite de longitud. Pide que continúe o aumenta maxTokens() en el plugin.',
    'using_tool' => 'Usando :tool…',
];
