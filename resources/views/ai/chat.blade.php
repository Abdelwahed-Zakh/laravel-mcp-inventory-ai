<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory AI Assistant</title>
    <link rel="stylesheet" href="{{ asset('css/ai-chat.css') }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js" defer></script>
    <script src="{{ asset('js/ai-chat.js') }}" defer></script>
</head>

<body>

<div class="app">

    <aside class="sidebar" id="sidebar">

        <div class="brand">
            <div class="brand-icon">AI</div>

            <div>
                <h2>Inventory AI</h2>
                <small>Intelligent assistant</small>
            </div>
        </div>

        <button id="new-chat" class="new-chat">
            + New conversation
        </button>

        <div class="sidebar-label">
            CONVERSATIONS
        </div>

        <div id="conversation-list"
             class="conversation-list">
        </div>

        <button id="load-more"
                class="load-more"
                hidden>
            Load more
        </button>

        <div class="sidebar-footer">
            <span class="status-dot"></span>

            <div>
                <strong>Qwen 2.5</strong>
                <small>Local LLM · Laravel MCP</small>
            </div>
        </div>

    </aside>

    <main class="main">

        <header class="header">

            <button id="toggle-sidebar"
                    class="icon-button"
                    aria-label="Toggle sidebar">
                ☰
            </button>

            <div class="header-title">
                <h1 id="conversation-title">
                    Inventory Assistant
                </h1>

                <small>
                    Powered by Laravel MCP
                </small>
            </div>

            <span class="local-badge">
                Local AI
            </span>

        </header>

        <div id="messages" class="messages">

            <section id="welcome" class="welcome">

                <div class="welcome-icon">AI</div>

                <h1>How can I help you?</h1>

                <p>
                    Search products, check stock levels
                    and analyze your inventory.
                </p>

                <div class="suggestions">

                    <button class="suggestion"
                            data-prompt="Show me all available products.">
                        <strong>Browse inventory</strong>
                        <span>Discover available products</span>
                    </button>

                    <button class="suggestion"
                            data-prompt="Find laptops costing less than 3000 TND.">
                        <strong>Search products</strong>
                        <span>Find laptops under 3000 TND</span>
                    </button>

                    <button class="suggestion"
                            data-prompt="Show products with stock below 10 units.">
                        <strong>Low stock</strong>
                        <span>Identify stock shortages</span>
                    </button>

                    <button class="suggestion"
                            data-prompt="Calculate the total inventory value.">
                        <strong>Inventory value</strong>
                        <span>Analyze total stock value</span>
                    </button>

                </div>

            </section>

        </div>

        <footer class="composer">

            <form id="chat-form">

                <div class="input-container">

                    <textarea
                        id="message-input"
                        placeholder="Ask about your inventory..."
                        maxlength="2000"
                        rows="1"
                        required
                    ></textarea>

                    <button id="send-button"
                            type="submit"
                            aria-label="Send message">
                        ➤
                    </button>

                </div>

            </form>

            <div class="composer-note">
                AI can make mistakes.
                Verify important inventory information.
            </div>

        </footer>

    </main>

</div>

</body>
</html>
