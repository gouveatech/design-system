# GT-FRAMEWORK-013 — Design System

## Retomada

- Feito e provado: pacote `gouveatech/design-system` 0.1.0 (candidato), 396 testes, PHPStan máximo, verificação em Chrome real nas 7 larguras, CI verde, clone limpo reproduzido.
- Decisões fechadas: contrato de tokens fechado e ordenado; primitivos separados de semânticos; tenants restritos a cor, família tipográfica e raio, com porta de contraste; CSS externo sem inline (CSP estrita).
- Bloqueio atual: nenhum. Tag, GitHub Release e Packagist ficam fora desta missão.
- Próximo passo: auditoria independente do candidato.

## Veredito

**CANDIDATO PRONTO PARA AUDITORIA.** Nenhuma tag, GitHub Release ou publicação no Packagist foi criada.

- Repositório: <https://github.com/gouveatech/design-system>, branch `main`.
- SHA funcional: `d7f2d60` (commit único, repositório novo).
- CI do SHA funcional: [run 50669012667](https://github.com/gouveatech/design-system/actions/runs/50669012667), 11/11 jobs verdes: PHP 8.1 a 8.5 em Ubuntu e Windows (cada job roda `composer check`, que inclui a verificação em Chrome real) e Code Audit com Git metadata.
- Checkout limpo: clone novo do GitHub, `composer install` e `composer check` completos passaram, e a árvore ficou sem alterações depois.
- Este relatório é documental e não altera o SHA funcional.

## O que foi entregue

| Requisito | Entrega |
|---|---|
| Tokens `--gt-*` | 123 tokens, contrato fechado e ordenado (`TokenRegistry`); referência gerada em `docs/TOKENS.md` |
| Primitivos × semânticos | `--gt-primitive-*` (literais, independentes do tema) separados dos papéis semânticos; papéis de cor apontam para primitivos por `var()`; teste de separação |
| Famílias de token | cores semânticas e paleta institucional, tipografia, espaçamento base 8px (meio passo de 4px), raios, elevação, z-index, containers, breakpoints, dimensões responsivas, foco e estados hover/active/disabled |
| Temas claro e escuro | `Theme`/`ThemeSet` imutáveis; seleção por atributo `data-gt-theme` e, sem atributo, por `prefers-color-scheme` (sem JavaScript) |
| Extensão e tenants | `ExtensionScope` (aplicação × tenant); `TenantTheme` com id validado, só cor, família e raio, porta de contraste nos dois modos, CSS próprio escopado em `[data-gt-tenant="id"]` com só as diferenças |
| WCAG 2.x | `Color`, `Contrast`, `AccessibilityAudit`: texto normal e grande AA, AAA reportado, não textual 3:1, foco, hover, active e disabled (isento e reportado); composição de transparência |
| CSS e distribuição | `CssRenderer` determinístico, `dist/` versionável com `manifest.json` (SHA-256 e SRI), sem npm/Vite/Webpack/React/Vue/Tailwind, CSP `default-src 'none'; style-src 'self'` |
| Demonstração | 5 páginas (claro, escuro, automática, tenant claro, tenant escuro) |
| Documentação | README, LICENSE (MIT), CHANGELOG, SECURITY, ARCHITECTURE, docs/ai, THEMING, ACCESSIBILITY, INTEGRATION, TOKENS |

Cores oficiais conferidas contra `docs/brand/PALETA_OFICIAL_GOUVEATECH.md`: azul `#1c76f9`, marinho `#0d1f3c`. Os demais degraus são tons funcionais derivados para estados e não são promovidos a cor de marca. A matemática reproduz os valores publicados na paleta (16,43:1, 4,19:1, 3,92:1; HSL 216°, 94,8%, 54,3%).

## Verificações

- `composer validate --strict`, PHP lint, `composer audit --locked`: limpos. PHPStan nível máximo, sem baseline, cobrindo `src`, `tests` e `scripts`: sem erros.
- PHPUnit: **396 testes, 7.231 asserções**.
  - Contraste e luminosidade: vetores conhecidos (21:1, 4,54/4,48 na fronteira de 4,5, 7,00 em `#595959`, 3,03/2,995 na fronteira de 3, 8,59, 4,00 e a paleta oficial) e limiares exatos sem arredondamento.
  - Conversão de cores: hex curto/longo/alfa, HSL ida e volta sem perda em uma grade de 225 cores, faixas e entradas malformadas.
  - Transparência: composição source-over, fundo translúcido recusado, pior caso de texto translúcido sobre cada superfície.
  - Tokens ausentes ou inválidos, valores malformados e injeção de CSS: cerca de 170 cargas por tipo de valor, nomes e ids hostis.
  - Herança e override: um primitivo re-pinta todos os papéis que o referenciam; ciclos e profundidade de referência.
  - Isolamento entre tenants: seletores só do próprio tenant, sem vazamento entre tenants nem para a base, base nunca mutada, tokens estruturais recusados.
  - Determinismo: bytes idênticos, ordem de inserção irrelevante, grafias equivalentes canonicalizam igual, sem timestamp.
  - Integração HTML/CSS real: estrutura, marcos, rótulos, ids, integridade SRI contra os bytes dos arquivos, toda classe usada existe no CSS entregue, todo `var()` lido é um token declarado, sem script/style/handler inline.
- **Verificação em navegador real** (`composer browser`): Chrome headless carrega as 5 páginas em iframes de 1920, 1440, 1366, 1280, 1024, 768 e 390 px, com o esquema de cor do sistema claro e escuro (5 × 7 × 2 = **70 medições**). Exige zero rolagem horizontal, nenhum elemento sem recorte além da borda e que as cores e o raio **computados** pelo navegador sejam idênticos aos previstos pelo resolvedor PHP. Teste de mutação: um `min-inline-size: 2400px` injetado no CSS foi detectado, com o elemento culpado apontado, e depois revertido.
- Code Audit `scan` e `git-meta`: zero achados.

## Defeitos encontrados durante a implementação (corrigidos antes da entrega)

1. `Color::toHsl()` podia devolver saturação marginalmente acima de 1 por arredondamento de ponto flutuante, e o próprio `fromHsl()` recusava o resultado. Achado pelo teste de ida e volta; resultado agora limitado ao intervalo. Regressão: `testHslRoundTripIsLosslessForEveryChannelLattice`.
2. Arquivos regravados pelo meu tooling no Windows saíram com CRLF, e o heredoc do `build.php` passou a gerar HTML com CRLF. O `build --verify` detectou a divergência. Normalizado para LF, com teste de regressão `testRepositoryTextFilesUseLineFeedsOnly`.
3. O verificador em navegador herdava o tema escuro do Windows do operador (a flag `preferredColorScheme` é 0 = escuro, 1 = claro). O esquema agora é sempre passado explicitamente, o que torna o resultado independente do sistema.
4. Falsos positivos nos meus próprios testes (um regex que casava `scroll-behavior:`, outro que casava o `/*!` do comentário de cabeçalho) foram corrigidos trocando regex por um mini parser de CSS que valida estrutura de fato.

## Limitações legítimas (documentadas)

- Passar na auditoria **não** torna a interface acessível: cobre apenas contraste de cor em nível de token. Teclado, semântica, nomes, ordem de foco, tamanho de alvo em contexto, movimento, zoom e tecnologias assistivas exigem revisão própria. O texto está em `AuditReport::SCOPE_NOTICE`, README e `docs/ACCESSIBILITY.md`.
- O pacote não traz arquivos de fonte; as pilhas (Montserrat, Open Sans) degradam para Arial e famílias genéricas. Carregar fontes é responsabilidade da aplicação ou de `gouveatech/assets`.
- Exige navegador com camadas `@layer`, container queries e `clamp()` (evergreen desde 2022/2023); não há fallback para engines antigos.
- Só cores hexadecimais em sRGB; sem espaços de cor modernos.
- `data-gt-tenant` e `data-gt-theme` devem estar no mesmo elemento e vir de estado confiável do servidor; servir só o CSS do próprio tenant é responsabilidade da aplicação.
- Integração com `gouveatech/assets` e `gouveatech/ui` está documentada como contrato futuro (manifest e vocabulário semântico), sem dependência nem acoplamento.
- O teste em navegador exige Chrome ou Chromium (variável `GT_CHROME` escolhe o binário). Está presente nos runners Ubuntu e Windows do GitHub e na máquina de desenvolvimento.

Não ficou defeito tecnicamente corrigível aberto.
