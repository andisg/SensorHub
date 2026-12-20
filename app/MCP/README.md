# MCP integration boundary

This namespace is reserved for the future Model Context Protocol server and its
tools/resources. MCP implementation is intentionally out of scope for the
initial project skeleton. Keep MCP transport and protocol concerns here and
delegate application operations to `Services`; do not put database access in
protocol handlers.
