<?php

return [
    'navigation_label' => 'Assistente IA',
    'placeholder' => 'Pergunte qualquer coisa ou digite @ para adicionar contexto',
    'greeting' => [
        'morning' => 'Bom dia!',
        'afternoon' => 'Boa tarde!',
        'evening' => 'Boa noite!',
        'morning_name' => 'Bom dia, :name!',
        'afternoon_name' => 'Boa tarde, :name!',
        'evening_name' => 'Boa noite, :name!',
    ],
    'modes' => [
        'ask' => 'Perguntar',
        'agent' => 'Agente',
    ],
    'scope' => [
        'all' => 'Todos os dados',
    ],
    'context_hint' => 'Para perguntar sobre os seus dados, escolha um tipo de dados ou mencione um registro com @.',
    'add_context' => 'Adicionar contexto',
    'remove_context' => 'Remover contexto',
    'new_conversation' => 'Nova conversa',
    'confirm_new_conversation' => [
        'heading' => 'Iniciar uma nova conversa?',
        'description' => 'A conversa atual será apagada. Você pode desfazer por alguns segundos depois.',
        'submit' => 'Apagar conversa',
    ],
    'conversation_cleared' => 'Conversa apagada',
    'undo' => 'Desfazer',
    'send' => 'Enviar',
    'searching' => 'Buscando…',
    'no_results' => 'Nenhum resultado',
    'errors' => [
        'failed' => 'O assistente não conseguiu responder. Tente novamente.',
    ],
    'truncated' => 'Esta resposta foi cortada porque atingiu o limite de tamanho. Peça para continuar ou aumente o maxTokens() no plugin.',
    'using_tool' => 'Usando :tool…',
];
