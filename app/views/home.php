<main>
    <section class="hero container">
        <div class="hero-copy">
            <p class="eyebrow eyebrow--dot">Speed is a system</p>
            <h1>Multiply what you get done <span class="grad">without multiplying your hours.</span></h1>
            <p class="hero-sub">KVSpeed turns the skills, projects, and businesses you want to accelerate into focused AI speed plans — then feeds you the automation breakthroughs that make them real.</p>
            <div class="hero-actions">
                <a class="btn btn--primary btn--large" href="<?= url('register') ?>"><?= icon('bolt') ?> Build your first profile</a>
                <a class="btn btn--ghost btn--large" href="#how">See how it works</a>
            </div>
            <ul class="hero-points">
                <li><?= icon('check') ?> 12 strategist prompts built in</li>
                <li><?= icon('check') ?> Your own OpenRouter models</li>
                <li><?= icon('check') ?> Curated automation news</li>
            </ul>
        </div>

        <div class="hero-visual" aria-hidden="true">
            <div class="mock mock--profile">
                <div class="mock-top">
                    <span class="mock-label">SPEED PROFILE</span>
                    <span class="mock-pill">ACTIVE</span>
                </div>
                <h3>Productized design service</h3>
                <p>Double delivery capacity without adding hours.</p>
                <div class="mock-tags">
                    <span>Business</span><span>Delivery</span><span>Offers</span>
                </div>
                <div class="mock-actions">
                    <span class="mock-btn is-on">80/20 &amp; 99/1</span>
                    <span class="mock-btn">Automate</span>
                    <span class="mock-btn">Delegate</span>
                </div>
            </div>

            <div class="mock mock--plan">
                <div class="mock-top">
                    <span class="mock-label">SPEED PLAN</span>
                    <span class="mock-model">OPENROUTER</span>
                </div>
                <h4>Highest-leverage move</h4>
                <ol class="mock-steps">
                    <li><span>01</span> Package the three most requested deliverables.</li>
                    <li><span>02</span> Replace discovery calls with a scored intake form.</li>
                    <li><span>03</span> Template the audit and hand research to an agent.</li>
                </ol>
                <div class="mock-foot">
                    <span>Est. 3.4× throughput</span>
                    <span>Start here →</span>
                </div>
            </div>

            <div class="multiplier-badge">
                <strong>3.4×</strong>
                <span>leverage per hour</span>
            </div>
        </div>
    </section>

    <section class="section container" id="how">
        <div class="section-head">
            <div>
                <p class="eyebrow">How it works</p>
                <h2>Describe the race. Get the system.</h2>
            </div>
            <p class="section-sub">Three steps from “I should be moving faster” to a plan you can actually run.</p>
        </div>

        <div class="steps">
            <article class="step">
                <span class="step-num">01</span>
                <h3>Build a speed profile</h3>
                <p>Name the thing you want to accelerate and give it context: goal, current state, constraints, tags, target date. The richer the brief, the sharper the plan.</p>
            </article>
            <article class="step">
                <span class="step-num">02</span>
                <h3>Send it through a lens</h3>
                <p>Pick a strategist preset — 80/20, automation, delegation, constraint removal — and your chosen OpenRouter model. Every plan is saved next to the profile.</p>
            </article>
            <article class="step">
                <span class="step-num">03</span>
                <h3>Feed the loop</h3>
                <p>Your newsroom pulls automation and AI breakthroughs, then surfaces the items that match your profile. New ideas land in context, not in another tab.</p>
            </article>
        </div>
    </section>

    <section class="section container" id="features">
        <div class="section-head">
            <div>
                <p class="eyebrow">The toolkit</p>
                <h2>Everything a multiplier needs.</h2>
            </div>
            <p class="section-sub">No dashboards for the sake of dashboards. Just the pieces that turn intent into throughput.</p>
        </div>

        <div class="feature-grid">
            <article class="feature">
                <span class="feature-icon"><?= icon('target') ?></span>
                <h3>Context-rich profiles</h3>
                <p>Goal, current state, constraints, tags and a target date. Enough context for the model to stop giving you generic advice.</p>
            </article>
            <article class="feature">
                <span class="feature-icon"><?= icon('sparkles') ?></span>
                <h3>A strategist prompt library</h3>
                <p>Twelve built-in lenses — 80/20 and 99/1, automation audits, delegation briefs, 30-day sprints — plus presets you write yourself.</p>
            </article>
            <article class="feature">
                <span class="feature-icon"><?= icon('layers') ?></span>
                <h3>Any OpenRouter model</h3>
                <p>A live catalogue with search, A–Z, newest and free-first sorting. Bring your own key, or let the workspace supply one.</p>
            </article>
            <article class="feature">
                <span class="feature-icon"><?= icon('search') ?></span>
                <h3>Signals, matched</h3>
                <p>Each profile watches the newsroom for its own keywords, so relevant automation ideas show up on the profile page.</p>
            </article>
            <article class="feature">
                <span class="feature-icon"><?= icon('newspaper') ?></span>
                <h3>A curated newsroom</h3>
                <p>Automation, AI, productivity and builder feeds pulled on a schedule, with summaries and a clean link to the source.</p>
            </article>
            <article class="feature">
                <span class="feature-icon"><?= icon('download') ?></span>
                <h3>Plans you keep</h3>
                <p>Every response is saved with its model, token usage and estimated cost. Copy it, download it as Markdown, or compare runs.</p>
            </article>
        </div>
    </section>

    <section class="section container" id="newsroom">
        <div class="split split--landing">
            <div>
                <p class="eyebrow">The newsroom</p>
                <h2>Automation intelligence, without the doomscroll.</h2>
                <p class="section-sub left">A curated set of feeds — n8n, Zapier, MIT Technology Review, OpenAI, Hugging Face, Hacker News and more — fetched by cron, deduplicated, summarised and stored in your own database.</p>
                <ul class="check-list">
                    <li><?= icon('check') ?> Headline, summary and source link for every item</li>
                    <li><?= icon('check') ?> Filter by category, source, or keyword</li>
                    <li><?= icon('check') ?> Profile-aware matches for cross-pollinating ideas</li>
                    <li><?= icon('check') ?> Add or disable sources whenever you like</li>
                </ul>
                <a class="text-link" href="<?= url('register') ?>">Open your newsroom <?= icon('arrow-right') ?></a>
            </div>
            <div class="news-preview">
                <div class="news-preview-head">
                    <span class="chip chip--lime chip--tiny">Live feed</span>
                    <span class="muted">Sample view</span>
                </div>
                <article class="preview-card">
                    <div class="news-meta">
                        <span class="source-dot"></span><span class="news-source">Automation</span><span class="news-sep">·</span><span>2h ago</span>
                    </div>
                    <h4>The automation patterns worth copying this week</h4>
                    <p>Workflow ideas, tooling changes and small systems that compound.</p>
                </article>
                <article class="preview-card">
                    <div class="news-meta">
                        <span class="source-dot"></span><span class="news-source">AI &amp; Breakthroughs</span><span class="news-sep">·</span><span>5h ago</span>
                    </div>
                    <h4>What new model releases actually change for small teams</h4>
                    <p>Capability shifts translated into practical leverage, not benchmarks.</p>
                </article>
                <article class="preview-card">
                    <div class="news-meta">
                        <span class="source-dot"></span><span class="news-source">Productivity</span><span class="news-sep">·</span><span>1d ago</span>
                    </div>
                    <h4>A calmer weekly system for shipping</h4>
                    <p>Fewer priorities, shorter cycles, a scoreboard you will actually update.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section container" id="hosting">
        <div class="hosting-card">
            <div>
                <p class="eyebrow">Built for boring hosting</p>
                <h2>Runs on the hosting you already pay for.</h2>
                <p class="section-sub left">PHP 8.1+, MySQL or MariaDB, and cron. No Node server, no build pipeline, no container required. Stripe Checkout handles the one recurring membership when you want to gate it.</p>
                <div class="hosting-points">
                    <span><?= icon('database') ?> MySQL / MariaDB</span>
                    <span><?= icon('clock') ?> Cron-ready</span>
                    <span><?= icon('card') ?> Stripe Checkout</span>
                    <span><?= icon('shield') ?> Your keys stay yours</span>
                </div>
            </div>
            <div class="terminal">
                <div class="terminal-bar"><span></span><span></span><span></span><em>setup</em></div>
<pre><code>cp config.example.php config.php
php bin/install.php
php cron/fetch_feeds.php</code></pre>
                <p>Plain PHP. Plain SQL. No surprises.</p>
            </div>
        </div>
    </section>

    <section class="section container">
        <div class="cta-band">
            <div>
                <p class="eyebrow">One profile away</p>
                <h2>Find your next multiplier.</h2>
                <p>Start with a skill, a project, or the business you are trying to grow. The first plan is a few minutes away.</p>
            </div>
            <div class="cta-actions">
                <a class="btn btn--primary btn--large" href="<?= url('register') ?>"><?= icon('bolt') ?> Start free</a>
                <a class="btn btn--ghost btn--large" href="<?= url('login') ?>">Sign in</a>
            </div>
        </div>
    </section>
</main>
