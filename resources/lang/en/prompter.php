<?php

return [
    'navigation_label' => 'AI Assistant',
    'placeholder' => 'Ask anything or type @ to add context',
    'greeting' => [
        'morning' => 'Good morning!',
        'afternoon' => 'Good afternoon!',
        'evening' => 'Good evening!',
        'morning_name' => 'Good morning, :name!',
        'afternoon_name' => 'Good afternoon, :name!',
        'evening_name' => 'Good evening, :name!',
    ],
    'modes' => [
        'ask' => 'Ask',
        'agent' => 'Agent',
    ],
    'scope' => [
        'all' => 'All data',
    ],
    'context_hint' => 'To ask about your data, choose a data type or mention a record with @.',
    'add_context' => 'Add context',
    'remove_context' => 'Remove context',
    'new_conversation' => 'New chat',
    'confirm_new_conversation' => [
        'heading' => 'Start a new chat?',
        'description' => 'The current conversation will be cleared. You can undo this for a few seconds afterwards.',
        'submit' => 'Clear conversation',
    ],
    'conversation_cleared' => 'Conversation cleared',
    'undo' => 'Undo',
    'send' => 'Send',
    'searching' => 'Searching…',
    'no_results' => 'No results',
    'errors' => [
        'failed' => 'The assistant could not answer. Please try again.',
    ],
    'truncated' => 'This answer was cut short because it reached the length limit. Ask to continue, or raise maxTokens() in the plugin.',
    'using_tool' => 'Using :tool…',
];
