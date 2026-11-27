<?php
declare(strict_types=1);

/**
 * Default system prompt presets and curated automation/AI feeds.
 * Presets are read-only for users (they can duplicate and edit them).
 */
return [
    'presets' => [
        [
            'label'    => 'Speed strategies',
            'template' => "Give me the highest-leverage strategies for increasing my speed in {profile}. Rank them by impact-to-effort, and for each one include the first concrete move and how I will know it worked.",
        ],
        [
            'label'    => 'Step-by-step system',
            'template' => "Design a step-by-step operating system for increasing my speed in {profile}. Cover the weekly cadence, the three metrics that matter, the tools, and a 30-day rollout with milestones.",
        ],
        [
            'label'    => 'Multiply & duplicate',
            'template' => "Show me how to multiply and duplicate my output in {profile}. Identify what can be templated, delegated, outsourced, automated, or productized. Estimate the multiplier and setup cost for each.",
        ],
        [
            'label'    => 'Tools & automations',
            'template' => "Recommend the smallest reliable stack of tools, automations, and AI workflows that would increase my speed in {profile}. Include rough costs, what to set up first, and what to ignore.",
        ],
        [
            'label'    => 'Automate the bottleneck',
            'template' => "Map the workflow in {profile}. For each step decide: automate, delegate, simplify, or delete. Then give me a plain-language recipe for automating the biggest bottleneck first.",
        ],
        [
            'label'    => 'Efficiency audit',
            'template' => "Audit {profile} for wasted time, handoffs, context switching, and bottlenecks. Give me a prioritized list of efficiency gains with estimated hours saved per week and the effort to implement each.",
        ],
        [
            'label'    => '80/20 and 99/1',
            'template' => "Apply 80/20 and 99/1 thinking to {profile}. What 20% of inputs produce 80% of the results, and what 1% could produce 99%? Tell me exactly what to double down on and what to cut.",
        ],
        [
            'label'    => 'More done in less time',
            'template' => "Give me strategies for getting significantly more done in less time in {profile}. Include timeboxing, batching, elimination, leverage plays, and a realistic weekly schedule.",
        ],
        [
            'label'    => 'Constraint removal',
            'template' => "Identify the single biggest constraint limiting my speed in {profile}. Give me three ways to remove it this week, with effort estimates, and a signal that tells me it worked.",
        ],
        [
            'label'    => '30-day speed sprint',
            'template' => "Turn {profile} into a focused 30-day speed sprint. Give me weekly themes, daily actions of 30 minutes or less, checkpoints, and a one-line scoreboard I can update each day.",
        ],
        [
            'label'    => 'Delegation brief',
            'template' => "Write a delegation brief for {profile} that I can hand to a contractor or an AI agent. Include the outcome, scope, constraints, definition of done, context they need, and the first three tasks.",
        ],
        [
            'label'    => 'Leverage map',
            'template' => "Build a leverage map for {profile}: assets I can create once and reuse, compounding loops, distribution channels, and partnerships or communities that would multiply my results.",
        ],
    ],

    'feeds' => [
        ['name' => 'n8n Blog', 'url' => 'https://n8n.io/blog/rss/', 'category' => 'Automation'],
        ['name' => 'Zapier Blog', 'url' => 'https://zapier.com/blog/feeds/latest/', 'category' => 'Automation'],
        ['name' => 'The Rundown AI', 'url' => 'https://www.therundown.ai/feed', 'category' => 'AI & Breakthroughs'],
        ['name' => 'MIT Technology Review · AI', 'url' => 'https://www.technologyreview.com/topic/artificial-intelligence/feed', 'category' => 'AI & Breakthroughs'],
        ['name' => 'Google AI', 'url' => 'https://blog.google/technology/ai/rss/', 'category' => 'AI & Breakthroughs'],
        ['name' => 'OpenAI News', 'url' => 'https://openai.com/news/rss.xml', 'category' => 'AI & Breakthroughs'],
        ['name' => 'Hugging Face', 'url' => 'https://huggingface.co/blog/feed.xml', 'category' => 'AI & Breakthroughs'],
        ['name' => 'WIRED · AI', 'url' => 'https://www.wired.com/feed/tag/ai/latest/rss', 'category' => 'AI & Breakthroughs'],
        ['name' => 'MarkTechPost', 'url' => 'https://www.marktechpost.com/feed/', 'category' => 'AI & Breakthroughs'],
        ['name' => 'AI News (smol.ai)', 'url' => 'https://news.smol.ai/rss.xml', 'category' => 'AI & Breakthroughs'],
        ['name' => "Lenny's Newsletter", 'url' => 'https://www.lennysnewsletter.com/feed', 'category' => 'Productivity'],
        ['name' => 'Buffer Resources', 'url' => 'https://buffer.com/resources/feed/', 'category' => 'Productivity'],
        ['name' => 'Hacker News', 'url' => 'https://hnrss.org/frontpage', 'category' => 'Builder Signals'],
        ['name' => 'Simon Willison', 'url' => 'https://simonwillison.net/atom/everything/', 'category' => 'Builder Signals'],
        ['name' => 'Ars Technica', 'url' => 'https://feeds.arstechnica.com/arstechnica/technology-lab', 'category' => 'Builder Signals'],
    ],
];
