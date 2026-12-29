# Herramientas de ventas para Claude Code (sesión 2026-12-14)

## Qué se pidió

El usuario compartió una publicación con cuatro herramientas de «agentes de ventas» para Claude Code y pidió
evaluarlas. Después pidió instalar la 2 y la 4 **solo para este proyecto**.

## Evaluación (lectura de READMEs + instalador; no se auditó todo el código)

| # | Repositorio | Qué es | Costo | ¿Envía correos solo? | Veredicto |
|---|---|---|---|---|---|
| 1 | `saif01/harvey` (fork de `ethanplusai/sellbird`) | Robot que busca empresas, deduce correos y envía campañas cada 15 min | Python, dominio secundario con Workspace (~$7/mes), warmup TrulyInbox (~$22/mes, enlace de afiliado) | Por defecto pide aprobación; tiene modo automático | No recomendado |
| 2 | `zubair-trabzada/ai-sales-team-claude` | 14 skills `/sales …` + 5 subagentes; investiga, califica (BANT/MEDDIC) y redacta borradores | Gratis | No, solo genera archivos | **Instalado** |
| 3 | `stalarai/skills` | Skills conectadas al MCP de pago de Stalar | Solo por invitación, sin precios públicos | Tras vista previa | Descartado |
| 4 | `coreyhaines31/marketingskills` | 53 guías de marketing/ventas (cold-email, prospecting, pricing, copywriting, SEO…) | Gratis | No | **Instalado** |

Motivos para descartar Harvey: poca tracción (1 estrella), scraping de Google/Bing y LinkedIn opcional (contra los
términos de LinkedIn, lo admite su README), documentación contradictoria (dice aislar a Claude con `--safe-mode`,
pero su CLAUDE.md muestra `claude -p … --dangerously-skip-permissions`) y riesgo para la reputación del dominio
por correo en frío masivo.

El `install.sh` del #2 se leyó completo: solo hace `git clone` a un temporal y copia archivos a `~/.claude`;
sin sudo, sin tocar perfiles de shell, sin enviar datos. No se usó: se instaló a mano en el proyecto.

## Qué se instaló y dónde

- `.claude/skills/` (68 carpetas) y `.claude/agents/` (5 subagentes `sales-*`). Commit de origen:
  ai-sales-team-claude `efef8b8` (2026-03-26), marketingskills `64d38bd` (2026-12-11).
- AI Sales Team: `sales`, `sales-*` (14), scripts en `.claude/skills/sales/scripts/`, plantillas en
  `.claude/skills/sales/templates/`. Licencias MIT copiadas (`sales/LICENSE`, `MARKETINGSKILLS-LICENSE`).
- Marketing Skills: una carpeta por skill, sin las carpetas `evals/` (pruebas internas del autor).

### Cambios respecto al original

- Rutas: `sales-prospect` y `sales-report-pdf` buscaban `scripts/…` en la raíz del proyecto (no existe);
  ahora apuntan a `.claude/skills/sales/scripts/…`.
- Seguridad: `analyze_prospect.py` y `contact_finder.py` desactivaban la verificación del certificado HTTPS
  (`check_hostname = False`, `CERT_NONE`); se quitaron esas líneas.
- Revisión: los scripts solo leen páginas públicas (sitio del prospecto; en marketingskills también
  archive.org y crt.sh). Sin caracteres ocultos ni instrucciones sospechosas en las skills.

## Uso

Reabrir Claude Code en esta carpeta. Las skills están en inglés: pedir la respuesta en español.
Ejemplos: `/sales prospect https://empresa.com.gt`, `/sales outreach Empresa X`, «usa cold-email para escribir
un correo para vender Nexus ERP a una ferretería».

## Pendientes

- `/sales report-pdf` necesita `reportlab` (no instalado): `pip install --user reportlab beautifulsoup4`.
- Decidir si `.claude/` (5.5 MB) se sube al repositorio o se agrega al `.gitignore`. Nada está en git todavía.
