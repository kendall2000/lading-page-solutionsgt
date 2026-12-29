# Skills y Servidores MCP Instalados

Inventario de herramientas, skills, subagentes, hooks y servidores MCP configurados antes del formateo de la computadora (2026-12-29), para poder restaurar el entorno o dar contexto a la siguiente IA.

## 1. Servidores MCP

| Nombre | Tipo / Comando | Alcance | Notas |
|---|---|---|---|
| `codebase-memory-mcp` | Binario local (`/home/kmoreno/.local/bin/codebase-memory-mcp`) | Global (Claude Code y Antigravity) | Mantiene el grafo de conocimiento del código en `.codebase-memory/` (`artifact.json` y `graph.db.zst`). |
| `rider` | HTTP (`http://127.0.0.1:64482/stream`) | Global (`~/.claude.json`) | Integración local con JetBrains Rider. |

## 2. Skills y Subagentes del Proyecto (`.claude/`)

Ya están versionados dentro del repositorio en `.claude/` (no requieren reinstalación tras clonar el repo):

- **Subagentes (`.claude/agents/`):**
  - `sales-company.md`
  - `sales-competitive.md`
  - `sales-contacts.md`
  - `sales-opportunity.md`
  - `sales-strategy.md`
- **Skills (`.claude/skills/` — 68 carpetas):**
  - Paquete `ai-sales-team-claude` (`sales` y `sales-*`)
  - Paquete `marketingskills` (copywriting, cold-email, SEO, pricing, etc.)
  - Detalle de instalación, cambios y uso en [2026-12-14-herramientas-ventas.md](./2026-12-14-herramientas-ventas.md).

## 3. Skills, Agentes y Hooks Globales (`~/.claude/` y `~/.gemini/config/skills/`)

Estas herramientas estaban instaladas a nivel de usuario en la máquina local (fuera del repositorio):

### Skills globales (19)
Instaladas en `~/.claude/skills/` y enlazadas simbólicamente en `~/.gemini/config/skills/`:

- `animate`
- `animate-expo`
- `animation-performance`
- `animation-vocabulary`
- `apple-design`
- `ask-sonner`
- `break-ui`
- `choreograph`
- `codebase-memory`
- `emil-design-eng`
- `find-animation-opportunities`
- `improve-animations`
- `mobile-native`
- `pick-ui-library`
- `prototype`
- `remove-animations`
- `review-animations`
- `synced`
- `write-swift`

### Agentes y Hooks globales de `codebase-memory-mcp`
- **Agentes (`~/.claude/agents/`):**
  - `codebase-memory.md`
  - `codebase-memory-auditor.md`
  - `codebase-memory-scout.md`
- **Hooks (`~/.claude/hooks/`):**
  - `cbm-code-discovery-gate`
  - `cbm-session-reminder`
  - `cbm-subagent-reminder`
  - Configurados en `~/.claude/settings.json` bajo `PreToolUse`, `PostToolUse`, `SessionStart` y `SubagentStart`.

## 4. Documentación de contexto para la siguiente IA

- **Conversaciones exportadas:** [docs/conversaciones/README.md](./conversaciones/README.md)
- **Memoria persistente de Claude Code:** [docs/memoria-claude/MEMORY.md](./memoria-claude/MEMORY.md)
- **Resúmenes previos:**
  - [2026-11-11-facturacion-fel.md](./2026-11-11-facturacion-fel.md)
  - [2026-12-14-herramientas-ventas.md](./2026-12-14-herramientas-ventas.md)
