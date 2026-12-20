# GT-FRAMEWORK-013-REAUDIT-001 — Design System

## Retomada

- Feito e provado: auditoria de tokens, CSS, tenants, contraste e foco; dois defeitos corrigidos com regressões.
- Decisões fechadas: controles de formulário usam anel `3px solid currentColor`; links usam o token `--gt-color-focus-ring`.
- Bloqueio atual: nenhum. Código funcional no SHA `62e93411604084e00794e8b00e10f21d916f1454`; CI 11/11 verde.
- Próximo passo: entregar ao proprietário para decisão de release; nenhuma tag, release ou publicação foi criada.

## Veredito

**APROVADO PARA RELEASE.** Não criei tag, GitHub Release nem publicação Packagist.

- Repositório: <https://github.com/gouveatech/design-system>
- Branch: `main`
- SHA funcional aprovado: `62e93411604084e00794e8b00e10f21d916f1454`
- CI final: [run 50685499481 — 11/11 jobs verdes](https://github.com/gouveatech/design-system/actions/runs/50685499481), PHP 8.1–8.5 em Ubuntu e Windows, mais Code Audit e git-meta.

## Achados e correções

1. **Componentes HSL não finitos.** `Color::fromHsl()` aceitava `NAN` em saturação, luminosidade ou alpha. O caminho podia emitir warnings e produzir uma cor inválida. Agora todos os quatro componentes precisam ser finitos antes das verificações de faixa. A regressão cobre `NAN` e `INF` em cada parâmetro.
2. **Foco dos controles dependia da renderização nativa.** No Chrome Windows, o outline do input era computado como `currentColor` com offset `0px`, mesmo quando o token de foco tinha outra cor e offset. Isso diferia do estilo calculado para links. O contrato agora é explícito: inputs, selects e textareas usam outline de `3px solid currentColor`, sem offset; links e botões usam o token de foco e o offset de `2px`. O texto semântico passa pelas verificações de contraste em todas as superfícies e temas; em cores forçadas, o outline usa `Highlight`.
3. **Medição de foco no harness.** O teste agora aguarda a fila de foco, captura os valores computados antes de mover o foco e confere a identidade e o estilo do foco em input e link. A suíte confirma 70 combinações de página/largura, sem rolagem horizontal e com estilos computados válidos.

## Auditoria técnica

- **Tokens:** 123 entradas ordenadas no `TokenRegistry`; primitivas separadas dos papéis semânticos; os arquivos gerados e `docs/TOKENS.md` correspondem ao registro. Referências `var()` são validadas quanto à existência, ciclos e profundidade. Temas são imutáveis e overrides não alteram a instância base.
- **Segurança CSS:** nomes, ids de tenant e valores são validados antes da renderização. O escopo CSS de tenant usa id validado e só contém overrides permitidos; valores hostis, referências ausentes e referências cruzadas inválidas são rejeitados. O renderer não aceita texto CSS arbitrário nem URLs em tokens. A saída é determinística e o manifesto/SRI foi regenerado a partir dos bytes finais.
- **Isolamento:** regras de tenant ficam sob `[data-gt-tenant="…"]`; os testes verificam que um tenant não altera outro nem o tema base. O atributo de tenant e o tema precisam vir de estado confiável da aplicação.
- **Acessibilidade:** o cálculo usa luminância relativa sRGB, compõe transparência e compara valores não arredondados. Texto normal exige 4,5:1; componentes não textuais exigem 3:1. O teste solicitado para azul `blue-700` (`#124fb0`) com texto branco resulta em **7,5784:1**, acima de AAA para texto normal.
- **Temas, foco e CSP:** foram examinados tema claro/escuro, preferência do sistema, overrides de tenant, estados hover/active/disabled e foco visível. As páginas de demonstração continuam sem JavaScript e passam com CSP `default-src 'none'; style-src 'self'`.

## Verificações

- CI `50685499481`: 11/11 jobs verdes em PHP 8.1–8.5, Ubuntu e Windows. Os jobs passaram por `composer validate --strict`, lint, PHPUnit, PHPStan máximo, `composer audit --locked`, build verify e Chrome headless. O audit reportou zero advisories.
- PHPUnit: **397 testes, 7.243 asserções**.
- Browser: **70 medições**, cobrindo cinco páginas, sete larguras (1920, 1440, 1366, 1280, 1024, 768 e 390 px) e esquemas claro/escuro do sistema. Sem overflow horizontal; links e controles de formulário têm estilos de foco calculados conforme o contrato acima.
- PHPStan máximo: sem erros. PHP lint, `composer validate --strict` e `composer build:verify`: aprovados.
- Code Audit `scan` e `git-meta`: zero achados. Os commits usam a identidade Angelo Gouvea, sem coautoria.

## Limitações comprovadas

- O Chrome local não conseguiu iniciar neste Windows: Crashpad retornou `CreateFile` com `Win32 error 5`. A homologação real foi executada com Chrome headless na CI Windows e Ubuntu, portanto a limitação local não bloqueou a verificação.
- O relatório de acessibilidade cobre os tokens e combinações auditadas; não certifica uma interface completa, ordem de foco, semântica, zoom ou tecnologias assistivas. A aplicação ainda precisa revisar esses aspectos.
- A demonstração verifica o pacote e seus exemplos, não todas as interfaces que consumidores possam construir.

Não restou defeito corrigível identificado nesta auditoria.
