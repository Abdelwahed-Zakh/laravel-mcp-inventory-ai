# Laravel MCP Inventory AI

An AI-powered inventory management assistant built with **Laravel**, the **Model Context Protocol (MCP)** and a **local LLM**.

Instead of querying the database by hand, you ask questions in plain language: "Which products are low on stock?" or "Show me a pie chart of inventory value by category". The assistant answers using real data from your inventory.

The application implements all three parts of an MCP setup:

- **AI host:** runs the agent loop and talks to the LLM.
- **MCP client:** connects to the MCP server and calls its tools.
- **MCP server:** exposes the inventory tools.

## Features

- Natural language inventory queries
- Product search, filtering, sorting and pagination
- Stock analysis (low-stock and out-of-stock products)
- Inventory value calculation and category statistics
- Dynamic MCP tool discovery and execution
- Conversation history and memory
- Interactive charts with Chart.js
- Local LLM integration, so no paid AI API is required

## How it works

```mermaid
flowchart LR
    U[User] --> UI[Chat interface]
    UI --> A[AI agent]
    A <--> L["Local LLM<br/>(LM Studio)"]
    A --> C[MCP client]
    C --> S[MCP server]
    S --> T[Inventory tools]
    T --> D[(Database)]
```

The user sends a message from the chat interface. The AI agent forwards it to the local LLM together with the list of tools discovered from the MCP server. When the LLM asks for a tool, for example a product search, the agent validates the request and runs it through the MCP client. The MCP server executes the tool against the database. The result goes back to the LLM, which writes the final answer.

Chart requests such as "pie chart of inventory value by category" are built directly from real category statistics.

## Prerequisites

- PHP 8.2 or later
- Composer 2
- MySQL or MariaDB
- [LM Studio](https://lmstudio.ai/)

## Installation

**1. Clone the repository**

```bash
git clone https://github.com/Abdelwahed-Zakh/laravel-mcp-inventory-ai.git
cd laravel-mcp-inventory-ai
```

**2. Install the Composer dependencies**

```bash
composer install
```

**3. Create the `.env` file**

```bash
cp .env.example .env
```

On Windows (PowerShell), use `Copy-Item .env.example .env` instead.

**4. Generate the application key**

```bash
php artisan key:generate
```

**5. Configure the database**

Create an empty database, for example `inventory_mcp`:

```sql
CREATE DATABASE inventory_mcp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Then update the connection settings in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inventory_mcp
DB_USERNAME=root
DB_PASSWORD=
```

**6. Run the migrations and seed the demo products**

```bash
php artisan migrate
php artisan db:seed
```

The seeder adds about 200 demo products across 10 categories.

## Configure LM Studio

1. Download and install LM Studio from [lmstudio.ai](https://lmstudio.ai/).
2. In LM Studio, search for and download a model that supports tool calling, such as **Qwen2.5-3B-Instruct**.
3. Load the model.
4. Open the **Developer** tab and start the local server. It listens on `http://127.0.0.1:1234` by default.
5. Check that the API responds by opening [http://127.0.0.1:1234/v1/models](http://127.0.0.1:1234/v1/models) in your browser. It returns the list of loaded models.
6. Configure the LLM settings in `.env`:

   ```dotenv
   LLM_BASE_URL=http://127.0.0.1:1234/v1
   LLM_MODEL=qwen2.5-3b-instruct
   ```

7. Set `LLM_MODEL` to the exact `id` returned by `/v1/models`.

You can use any other model that supports tool calling. Larger models usually give more accurate answers.

Optional settings: `LLM_TEMPERATURE`, `LLM_MAX_TOKENS`, `LLM_TIMEOUT`, `LLM_CONNECT_TIMEOUT` and `LLM_API_KEY`.

## Run the application

During a chat request, the application calls its own MCP endpoint (`/mcp/inventory`). The web server must therefore handle **more than one request at a time**. With a single worker, chat requests hang until they time out.

**Windows: Laravel Herd (recommended)**

1. Install [Laravel Herd](https://herd.laravel.com/).
2. From the project folder, run `herd link`. This serves the project at `http://<folder-name>.test`.
3. In `.env`, set `APP_URL` to that address, for example `APP_URL=http://laravel-mcp-inventory-ai.test`.
4. Open that URL in your browser.

**Linux / macOS: PHP development server**

Keep `PHP_CLI_SERVER_WORKERS=4` and `APP_URL=http://localhost:8000` in `.env`, then run:

```bash
php artisan serve --no-reload
```

Open `http://localhost:8000`. It redirects to the chat interface at `/ai/chat`.

The MCP server URL defaults to `APP_URL/mcp/inventory` (`MCP_SERVER_URL` in `.env`).

## Example questions

- Show me all available products.
- Find Dell laptops costing less than 3000 TND.
- Show products with stock below 10 units.
- Calculate the total inventory value.
- Which category has the highest inventory value?
- Give me a bar chart of total products by category.
- Show me a pie chart of inventory value by category.

## Security and limitations

This project is intended for local development and educational purposes. The chat API and the MCP endpoint are **not authenticated**, so add authentication before exposing it publicly.

Other limitations:
- Charts are not saved in the conversation history. A reopened conversation shows only the text answers.
- Direct chart detection recognizes English phrasings only.
- Chart.js is loaded from a CDN, so charts need internet access.
- Response quality depends on the selected LLM.
