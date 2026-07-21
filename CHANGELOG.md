# Changelog

## [1.1.0] - 2026-07-21

### Added
- Optional capture of the fully rendered prompt in addition to the last user turn:
  - `system_prompt` — the agent's `instructions()` output
  - `messages` — the serialized conversation history for agents implementing `Laravel\Ai\Contracts\Conversational`, as `[{role, content}]`; binary/attachment payloads are dropped and only lightweight metadata markers (attachment/tool-call/tool-result counts) are retained
- New `recording` config flags, all disabled by default so existing installs do not grow unexpectedly: `instructions`, `messages`, and a `max_instructions_length` cap
- New nullable columns on `ai_ledger_invocations`: `system_prompt` (longText) and `messages` (json)
- Invocation detail page shows System and Messages tabs when captured

## [1.0.0] - 2026-07-07

Initial release.

### Features
- Automatic recording of every `laravel/ai` agent invocation (prompt, response, token counts, cost, latency)
- Per-invocation tool call tracing for agent tools, MCP server tools, and MCP client tools
- Failover recording when `laravel/ai` switches provider mid-invocation
- Cost calculation for OpenAI, Anthropic, Gemini, Groq, DeepSeek, and Mistral models
- Built-in web dashboard (Blade + Alpine.js + Chart.js, no build step)
- Invocation detail page with prompt, response, tool calls, citations, and failovers tabs
- Tool call detail page with full arguments and result display
- Tag invocations with `#[Tag]` attribute or `AiLedger::tag()` programmatically
- Flexible filtering via `FilteringInvocation` and `FilteringToolCall` events
- `AiLedger::withoutLogging()` for suppressing individual invocations
- Two storage drivers: `database` (full-featured) and `file` (lightweight, local dev)
- `LoggingMcpClientDecorator` and automatic MCP server call interception
- Automatic daily pruning via the Laravel scheduler
- Artisan commands: `ai-log:status`, `ai-log:prune`, `ai-log:clear`
- Horizon-style authorization with publishable `AiLedgerApplicationServiceProvider`
