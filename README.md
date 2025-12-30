# WP AI RAG Chat (Local)

This repository contains:

- A `docker-compose.yaml` to run a local WordPress environment.
- A WordPress plugin (`wp-ai-rag-chat/`) that provides a local **RAG chat** using:
  - **Ollama** (chat + embeddings)
  - **Qdrant** (vector database)

## What you get

- A chat UI via shortcode: `[wp_ai_rag_chat]`
- A REST API endpoint for questions: `POST /wp-json/wp-airag-chat/v1/ask`
- Automatic ingestion on `save_post` (vectorizes content and upserts chunks into Qdrant)

## Requirements

- Docker + Docker Compose

## Quick start

1. Start all services:

```bash
docker compose up -d
```

2. Open WordPress:

- Site: `http://localhost:8080`

3. Complete the WordPress setup wizard.

4. Activate the plugin:

- WP Admin -> Plugins -> **WP AI RAG Chat (Local)** -> Activate

5. Ensure Ollama models are available.

The plugin defaults are:

- Chat model: `llama3`
- Embeddings model: `nomic-embed-text`

Download them inside the `ollama` container (example):

```bash
docker compose exec ollama ollama pull llama3
docker compose exec ollama ollama pull nomic-embed-text
```

6. Create a page and add the shortcode:

```text
[wp_ai_rag_chat]
```

## How ingestion works (RAG)

When you publish/update a supported post type, the plugin:

- Cleans HTML/shortcodes
- Splits the content into overlapping chunks
- Creates an embedding for each chunk using Ollama
- Upserts each chunk into Qdrant with payload:
  - `post_id`
  - `text`
  - `url`

Default allowed post types:

- `post,page,product`

You can change this in WP Admin:

- Settings -> **WP AI RAG Chat**

## How question answering works

For each question:

1. Create an embedding (Ollama)
2. Search top-k similar chunks (Qdrant)
3. Build a system prompt that includes the retrieved context
4. Ask the chat model (Ollama)

The response returns:

- `answer`
- `context_used` (the retrieved chunks)

## Configuration

In WP Admin:

- Settings -> **WP AI RAG Chat**

You can configure:

- Ollama API URL (default: `http://ollama:11434/api`)
- Qdrant URL (default: `http://qdrant:6333`)
- Collection name (default: `wp_posts_knowledge`)
- Models, top-k, min score, temperature
- Chunk size/overlap

Notes:

- If WordPress runs in Docker (this compose), `http://ollama:11434` and `http://qdrant:6333` work because they are service names.
- If WordPress runs outside Docker, use `http://localhost:11434` and `http://localhost:6333` instead.

## Troubleshooting

### 1) No context is retrieved

- Check that you have published content (and that ingestion ran).
- Ensure embeddings model is present in Ollama: `nomic-embed-text`.
- Ensure the plugin uses the same embedding model for ingestion and querying.

### 2) Qdrant collection does not exist

The plugin attempts to auto-create the collection when needed.

If you still have issues, check Qdrant is reachable:

- Qdrant UI/API: `http://localhost:6333`

### 3) Ollama is slow

- First generation/embedding can be slow (model warmup).
- CPU-only machines will be slower.

## Security notes

- The chat endpoint is public (permission callback allows anonymous usage).
- A simple rate limit is applied per IP to reduce abuse.

## Project structure

- `wp-ai-rag-chat/` WordPress plugin
- `docker-compose.yaml` local stack

## Author / Resources

Si este código te ha servido, profundizar en la lógica detrás de la IA es lo que te diferenciará como ingeniero. Echa un vistazo a mis libros:

- 📖 Explora la Inteligencia Artificial: https://amzn.eu/d/dSwYhue
- 💻 Programar con Inteligencia Artificial: https://amzn.eu/d/eK4f73N
- Canal de YouTube: https://www.youtube.com/@jokioki?sub_confirmation=1

## Suggested commits

- `feat(docker): add wordpress environment with qdrant + ollama`
- `feat(plugin): add local rag chat plugin with ingestion`
