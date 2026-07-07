# Changelog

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
