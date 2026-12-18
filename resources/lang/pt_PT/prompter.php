<?php

return [
    'navigation_label' => 'Assistente IA',
    'placeholder' => 'Pergunte qualquer coisa ou escreva @ para adicionar contexto',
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
    'context_hint' => 'Para perguntar sobre os seus dados, escolha um tipo de dados ou mencione um registo com @.',
    'add_context' => 'Adicionar contexto',
    'remove_context' => 'Remover contexto',
    'new_conversation' => 'Nova conversa',
    'confirm_new_conversation' => [
        'heading' => 'Iniciar uma nova conversa?',
        'description' => 'A conversa atual vai ser apagada. Pode anular durante alguns segundos a seguir.',
        'submit' => 'Apagar conversa',
    ],
    'conversation_cleared' => 'Conversa apagada',
    'undo' => 'Anular',
    'send' => 'Enviar',
    'searching' => 'A pesquisar…',
    'no_results' => 'Sem resultados',
    'errors' => [
        'failed' => 'O assistente não conseguiu responder. Tente novamente.',
    ],
    'truncated' => 'Esta resposta foi cortada por ter atingido o limite de tamanho. Pede para continuar, ou aumenta o maxTokens() no plugin.',
    'using_tool' => 'A usar :tool…',
];
