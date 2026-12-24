class InventoryChat {

    constructor() {

        this.apiUrl = '/api/ai';

        this.conversationId = null;
        this.isLoading = false;
        this.currentPage = 1;
        this.conversations = [];
        this.charts = new Set();

        this.messages = document.getElementById('messages');
        this.input = document.getElementById('message-input');
        this.form = document.getElementById('chat-form');
        this.sendButton = document.getElementById('send-button');

        this.conversationList =
            document.getElementById('conversation-list');

        this.title =
            document.getElementById('conversation-title');

        this.sidebar =
            document.getElementById('sidebar');

        this.loadMore =
            document.getElementById('load-more');

        this.welcomeTemplate =
            document.getElementById('welcome').cloneNode(true);

        this.bindEvents();

        if (window.innerWidth <= 768) {
            this.sidebar.classList.add('collapsed');
        }

        this.loadConversations();
    }

    // -----------------------------
    // Event handlers
    // -----------------------------

    bindEvents() {

        this.form.addEventListener('submit', event => {
            event.preventDefault();
            this.sendMessage();
        });

        this.input.addEventListener('keydown', event => {

            if (
                event.key === 'Enter'
                && !event.shiftKey
                && !event.isComposing
            ) {
                event.preventDefault();
                this.sendMessage();
            }
        });

        this.input.addEventListener('input', () => {
            this.resizeInput();
        });

        document.getElementById('new-chat')
            .addEventListener('click', () => {
                this.newConversation();
            });

        document.getElementById('toggle-sidebar')
            .addEventListener('click', () => {
                this.sidebar.classList.toggle('collapsed');
            });

        this.messages.addEventListener('click', event => {

            const button = event.target.closest('[data-prompt]');

            if (button && !this.isLoading) {
                this.input.value = button.dataset.prompt;
                this.sendMessage();
            }
        });

        this.loadMore.addEventListener('click', () => {
            this.loadConversations(this.currentPage + 1);
        });
    }

    // -----------------------------
    // HTTP Client
    // -----------------------------

    async request(endpoint, options = {}) {

        const response = await fetch(
            `${this.apiUrl}${endpoint}`,
            {
                ...options,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    ...options.headers
                }
            }
        );

        let data;

        try {
            data = await response.json();
        } catch {
            throw new Error(
                'The server returned an invalid response.'
            );
        }

        if (!response.ok) {

            throw new Error(
                data.data?.content
                || data.message
                || `HTTP error ${response.status}`
            );
        }

        return data;
    }

    // -----------------------------
    // Send message
    // -----------------------------

    async sendMessage() {

        const message = this.input.value.trim();

        if (!message || this.isLoading) {
            return;
        }

        this.setLoading(true);

        this.removeWelcome();

        this.appendMessage('user', message);

        this.input.value = '';
        this.resizeInput();

        const loader = this.showLoader();

        try {

            const response = await this.request('/chat', {
                method: 'POST',
                body: JSON.stringify({
                    message: message,
                    conversation_id: this.conversationId
                })
            });

            if (!response.success) {
                throw new Error(
                    response.data?.content
                    || 'The agent could not complete the request.'
                );
            }

            const data = response.data;

            this.conversationId = data.conversation_id;
            this.title.textContent = data.title;

            loader.remove();

            this.appendMessage(
                'assistant',
                data.content,
                data
            );

            await this.loadConversations();

        } catch (error) {

            loader.remove();

            this.appendMessage(
                'error',
                error.message
            );

            this.input.value = message;
            this.resizeInput();

        } finally {

            this.setLoading(false);
            this.input.focus();
        }
    }

    // -----------------------------
    // Conversation management
    // -----------------------------

    async loadConversations(page = 1) {

        this.loadMore.disabled = true;

        try {

            const response = await this.request(
                `/conversations?page=${page}`
            );

            this.currentPage = response.current_page;

            if (page === 1) {
                this.conversations = response.data;
            } else {
                this.conversations = [
                    ...this.conversations,
                    ...response.data
                ];
            }

            this.renderConversations();

            this.loadMore.hidden =
                !response.next_page_url;

        } catch (error) {

            console.error(
                'Unable to load conversations:',
                error
            );

        } finally {

            this.loadMore.disabled = false;
        }
    }

    renderConversations() {

        this.conversationList.replaceChildren();

        for (const conversation of this.conversations) {

            const item = document.createElement('div');

            item.className = 'conversation-item';

            if (conversation.id === this.conversationId) {
                item.classList.add('active');
            }

            const openButton = document.createElement('button');

            openButton.className = 'conversation-open';
            openButton.textContent = conversation.title;
            openButton.title = conversation.title;

            openButton.addEventListener('click', () => {
                this.openConversation(conversation.id);
            });

            const deleteButton =
                document.createElement('button');

            deleteButton.className = 'delete-button';
            deleteButton.textContent = '×';
            deleteButton.title = 'Delete conversation';

            deleteButton.addEventListener('click', () => {
                this.deleteConversation(conversation.id);
            });

            item.append(openButton, deleteButton);

            this.conversationList.appendChild(item);
        }
    }

    async openConversation(id) {

        if (this.isLoading) {
            return;
        }

        this.setLoading(true);

        try {

            const conversation = await this.request(
                `/conversations/${id}`
            );

            this.conversationId = conversation.id;
            this.title.textContent = conversation.title;

            this.clearMessages();

            for (const message of conversation.messages) {

                this.appendMessage(
                    message.role,
                    message.content,
                    message
                );
            }

            if (!conversation.messages.length) {
                this.showWelcome();
            }

            this.renderConversations();

            if (window.innerWidth <= 768) {
                this.sidebar.classList.add('collapsed');
            }

        } catch (error) {

            alert(error.message);

        } finally {

            this.setLoading(false);
        }
    }

    newConversation() {

        if (this.isLoading) {
            return;
        }

        this.conversationId = null;

        this.title.textContent = 'Inventory Assistant';

        this.clearMessages();

        this.showWelcome();

        this.renderConversations();

        this.input.value = '';
        this.resizeInput();

        if (window.innerWidth <= 768) {
            this.sidebar.classList.add('collapsed');
        }

        this.input.focus();
    }

    async deleteConversation(id) {

        if (this.isLoading) {
            return;
        }

        if (!confirm('Delete this conversation?')) {
            return;
        }

        this.setLoading(true);

        try {

            await this.request(
                `/conversations/${id}`,
                {
                    method: 'DELETE'
                }
            );

            if (this.conversationId === id) {

                this.conversationId = null;

                this.title.textContent =
                    'Inventory Assistant';

                this.clearMessages();

                this.showWelcome();
            }

            await this.loadConversations();

        } catch (error) {

            alert(error.message);

        } finally {

            this.setLoading(false);
        }
    }

    // -----------------------------
    // Message rendering
    // -----------------------------

    appendMessage(role, content, metadata = null) {

        const message = document.createElement('article');

        message.className = `message ${role}`;

        if (role !== 'user') {

            const avatar = document.createElement('div');

            avatar.className = 'avatar';
            avatar.textContent = 'AI';

            message.appendChild(avatar);
        }

        const body = document.createElement('div');

        body.className = 'message-body';

        if (role !== 'user') {

            const label = document.createElement('div');

            label.className = 'message-label';

            label.textContent = role === 'error'
                ? 'Error'
                : 'Inventory Assistant';

            body.appendChild(label);
        }

        const text = document.createElement('div');

        text.className = 'message-content';

        // Render plain text to prevent HTML injection.
        text.textContent = content ?? '';

        body.appendChild(text);

        if (role === 'assistant' && Array.isArray(metadata?.artifacts)) {
            this.appendArtifacts(body, metadata.artifacts);
        }

        if (metadata) {
            this.appendToolExecutions(body, metadata.tool_executions ?? []);
            if (metadata.usage || metadata.iterations != null) {
                this.appendStatistics(body, metadata);
            }
        }

        message.appendChild(body);

        this.messages.appendChild(message);

        this.scrollToBottom();

        return message;
    }

    // -----------------------------
    // Artifact and chart rendering
    // -----------------------------

    appendArtifacts(container, artifacts) {
        for (const artifact of artifacts) {
            if (artifact?.type === 'chart') {
                this.appendChart(container, artifact);
            }
        }
    }

    appendChart(container, artifact) {
        const showError = text => {
            const error = document.createElement('div');
            error.className = 'message-content';
            error.textContent = text;
            container.appendChild(error);
        };

        if (typeof window.Chart !== 'function') {
            showError('Chart.js is unavailable.');
            return;
        }

        const horizontal = artifact.chart_type === 'horizontal_bar';
        const type = horizontal ? 'bar' : artifact.chart_type;
        const circular = ['pie', 'doughnut'].includes(type);

        if (!['bar', 'pie', 'doughnut'].includes(type)) {
            showError('Unsupported chart type.');
            return;
        }

        const labels = artifact.labels;
        const source = artifact.datasets;

        if (!Array.isArray(labels) || !labels.length ||
            !labels.every(label => typeof label === 'string') ||
            !Array.isArray(source) || !source.length ||
            !source.every(dataset => dataset &&
                Array.isArray(dataset.data) &&
                dataset.data.length === labels.length &&
                dataset.data.every(value => typeof value === 'number' &&
                    Number.isFinite(value) && (!circular || value >= 0)))) {
            showError('No valid chart data available.');
            return;
        }

        const wrapper = document.createElement('div');
        wrapper.className = 'chart-artifact';
        const title = document.createElement('h3');
        title.className = 'chart-title';
        title.textContent = artifact.title || 'Inventory chart';
        const canvasContainer = document.createElement('div');
        canvasContainer.className = 'chart-canvas-container';
        const canvas = document.createElement('canvas');
        canvas.setAttribute('role', 'img');
        canvas.setAttribute('aria-label', title.textContent);
        canvasContainer.appendChild(canvas);
        wrapper.append(title, canvasContainer);
        container.appendChild(wrapper);

        const colors = [
            '#3b82f6', '#14b8a6', '#f59e0b', '#8b5cf6', '#ef4444',
            '#06b6d4', '#84cc16', '#ec4899', '#6366f1', '#f97316'
        ];

        const datasets = source.map((dataset, index) => ({
            label: typeof dataset.label === 'string' ? dataset.label : 'Value',
            data: dataset.data,
            backgroundColor: circular || source.length === 1
                ? labels.map((_, i) => colors[i % colors.length])
                : colors[index % colors.length],
            borderRadius: circular ? 0 : 5,
            borderWidth: 0
        }));

        const options = {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: horizontal ? 'y' : 'x',
            plugins: {
                legend: {
                    display: circular || datasets.length > 1,
                    labels: { color: '#d1d5db' }
                },
                tooltip: { enabled: true }
            }
        };

        if (!circular) {
            options.scales = {
                x: { beginAtZero: true, ticks: { color: '#9ca3af' },
                    grid: { color: 'rgba(255,255,255,0.06)' } },
                y: { beginAtZero: true, ticks: { color: '#9ca3af' },
                    grid: { color: 'rgba(255,255,255,0.06)' } }
            };
        }

        requestAnimationFrame(() => {
            if (!canvas.isConnected) return;
            try {
                const chart = new window.Chart(canvas, {
                    type,
                    data: { labels, datasets },
                    options
                });
                this.charts.add(chart);
                this.scrollToBottom();
            } catch (error) {
                window.Chart.getChart(canvas)?.destroy();
                wrapper.remove();
                showError('Unable to display this chart.');
                console.error('Chart rendering failed:', error);
            }
        });
    }

    clearMessages() {
        for (const chart of this.charts) {
            chart.destroy();
        }
        this.charts.clear();
        this.messages.replaceChildren();
    }

    appendToolExecutions(container, executions) {

        if (!executions.length) {
            return;
        }

        const details = document.createElement('details');

        details.className = 'tool-list';

        const summary = document.createElement('summary');

        summary.textContent =
            `${executions.length} tool(s) executed`;

        details.appendChild(summary);

        for (const execution of executions) {

            const item = document.createElement('div');

            item.className = execution.success
                ? 'tool-item'
                : 'tool-item failed';

            item.textContent =
                `${execution.success ? '✓' : '✗'} ${execution.tool}`;

            details.appendChild(item);
        }

        container.appendChild(details);
    }

    appendStatistics(container, metadata) {

        const stats = document.createElement('div');

        stats.className = 'message-stats';

        const seconds = (
            (metadata.execution_time_ms ?? 0) / 1000
        ).toFixed(1);

        stats.textContent = [
            `${metadata.iterations ?? 0} iterations`,
            `${metadata.usage?.total_tokens ?? 0} tokens`,
            `${seconds}s`
        ].join(' · ');

        container.appendChild(stats);
    }

    // -----------------------------
    // UI utilities
    // -----------------------------

    showLoader() {

        const loader = this.appendMessage(
            'assistant',
            'Analyzing your request...'
        );

        const dots = document.createElement('div');

        dots.className = 'loading-dots';

        for (let i = 0; i < 3; i++) {
            dots.appendChild(
                document.createElement('span')
            );
        }

        loader.querySelector('.message-content')
            .appendChild(dots);

        this.scrollToBottom();

        return loader;
    }

    setLoading(value) {

        this.isLoading = value;

        this.sendButton.disabled = value;
        this.input.disabled = value;

        document.getElementById('new-chat')
            .disabled = value;
    }

    showWelcome() {

        this.messages.appendChild(
            this.welcomeTemplate.cloneNode(true)
        );
    }

    removeWelcome() {

        document.getElementById('welcome')?.remove();
    }

    resizeInput() {

        this.input.style.height = 'auto';

        this.input.style.height =
            Math.min(this.input.scrollHeight, 160) + 'px';
    }

    scrollToBottom() {

        this.messages.scrollTop =
            this.messages.scrollHeight;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    new InventoryChat();
});
