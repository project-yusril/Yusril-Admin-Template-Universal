<?php

return [
    'categories' => ['business' => 'Business', 'ai-data' => 'AI & Data'],
    'templates' => [
        'ecommerce' => [
            'enabled' => true,
            'name' => 'E-Commerce Dashboard',
            'category' => 'business',
            'icon' => 'shopping-cart',
            'description' => 'Track orders, inventory and net revenue from the same store records.',
            'tags' => ['Business', 'E-Commerce', 'Sales'],
            'features' => ['Order totals and refunds', 'Sales and inventory summaries', 'Read-only transaction details'],
            'pages' => ['Overview', 'Orders', 'Inventory'],
            'tech_stack' => ['Laravel', 'Blade', 'PostgreSQL'],
        ],
        'rag-llm' => [
            'enabled' => true,
            'name' => 'RAG / LLM Dashboard',
            'category' => 'ai-data',
            'icon' => 'brain',
            'description' => 'Inspect ready documents and trace indexed excerpts to their original sources.',
            'tags' => ['AI & Data', 'RAG', 'Knowledge'],
            'features' => ['Private document library', 'Indexed excerpts', 'Source and word ranges', 'Deterministic demo data'],
            'pages' => ['Overview', 'Documents'],
            'tech_stack' => ['Laravel', 'Blade', 'PostgreSQL'],
        ],
    ],
];
