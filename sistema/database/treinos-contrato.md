# Contrato inicial — Treinamentos / Configurações de Exercícios

Este documento fixa o contrato de dados do primeiro corte. Ele serve para manter
SQL, PHP e view alinhados enquanto os módulos são refinados.

## Módulos

| Módulo (`data-module`) | Pasta da view | Objetivo |
| --- | --- | --- |
| `meus-treinamentos` | `view/meus-treinamentos/` | Início de Treinamentos: resumo, rotinas recentes e atalhos. |
| `minhas-rotinas` | `view/minhas-rotinas/` | Montagem de rotinas e esqueleto de execução/registro de treino. |
| `exercicios` | `view/exercicios/` | Treinamentos > Configurações: abas de exercícios, grupos musculares e equipamentos. |

## Convenções

- Tabelas `tb_treino_*`, `ENGINE=InnoDB`, `utf8mb4` / `utf8mb4_unicode_ci`.
- PK `id`; colunas `criado_em`/`atualizado_em` para entidades persistidas.
- `usuario_id` é reservado, **nullable e sem FK/controle neste corte**.
- Valores de intensidade do mapa corporal: `0..10` (0 = sem ênfase, 10 = máxima).
- Unidades: carga em kg (`DECIMAL(10,2)`), tempo em segundos, distância em metros.
- Tipos de série: `aquecimento`, `normal`, `ate_falha`, `drop_set`.
- Toda mutação via POST com header `X-CSRF-Token`; leitura via GET.

## Tabelas

### Catálogo

1. `tb_treino_grupo_muscular` — `id`, `nome`, `descricao NULL`, `ativo`, `ordem`, timestamps.
2. `tb_treino_equipamento` — `id`, `nome`, `descricao NULL`, `ativo`, `ordem`, timestamps.
3. `tb_treino_grupo_equipamento` — `grupo_id`, `equipamento_id`, PK composta. Vínculo N:N usado nos formulários de grupo e equipamento.
4. `tb_treino_musculo` — `id`, `codigo` (ID do body-muscles, único), `nome` em português, `grupo_anatomico`, `vista` (`front`/`back`), `ativo`, `ordem`, timestamps. Seed gerado a partir de `MUSCLE_MAP`.
5. `tb_treino_exercicio` — `id`, `nome`, `grupo_muscular_id NULL` (grupo principal/legado), `equipamento_id NULL`, `carga`, `repeticoes`, `tempo`, `distancia`, `series` (TINYINT(1)), `ativo`, `ordem`, timestamps.
6. `tb_treino_exercicio_musculo` — `exercicio_id`, `musculo_id`, `papel` (`primario`/`secundario`), `intensidade TINYINT UNSIGNED 0..10`, PK `(exercicio_id, musculo_id)`.
7. `tb_treino_grupo_musculo` — `grupo_id`, `musculo_id`, PK composta. Vincula o cadastro de grupo muscular aos músculos do body-muscles (pares esquerdo/direito são agrupados na UI; ao selecionar um item os dois IDs são gravados).
8. `tb_treino_exercicio_grupo` — `exercicio_id`, `grupo_id`, `papel` (`primario`/`secundario`), PK composta. Grupos musculares trabalhados por exercício; a intensidade fica em `tb_treino_exercicio_musculo`.

### Rotina e execução

7. `tb_treino_rotina` — `id`, `nome`, `descricao NULL`, `usuario_id NULL`, `ativo`, timestamps.
8. `tb_treino_rotina_exercicio` — `id`, `rotina_id`, `exercicio_id`, `ordem`, `observacao NULL`, timestamps; unique `(rotina_id, exercicio_id)`.
9. `tb_treino_rotina_serie` — `id`, `rotina_exercicio_id`, `numero`, `tipo`, `carga NULL`, `repeticoes NULL`, `tempo_segundos NULL`, `distancia_m NULL`, `descanso_segundos NULL`, timestamps; unique `(rotina_exercicio_id, numero)`.
10. `tb_treino_sessao` — `id`, `rotina_id`, `usuario_id NULL`, `iniciada_em`, `finalizada_em NULL`, `observacao NULL`, timestamps.
11. `tb_treino_sessao_exercicio` — `id`, `sessao_id`, `exercicio_id`, `ordem`, `observacao NULL`, timestamps.
12. `tb_treino_sessao_serie` — `id`, `sessao_exercicio_id`, `numero`, `tipo`, `carga NULL`, `repeticoes NULL`, `tempo_segundos NULL`, `distancia_m NULL`, `descanso_segundos NULL`, `concluida_em NULL`, timestamps; unique `(sessao_exercicio_id, numero)`.

Regras de integridade sugeridas: catálogo referenciado usa `ON DELETE RESTRICT` ou
`SET NULL` nos exercícios; dependências de rotina/sessão usam `CASCADE`; sementes
usam `INSERT IGNORE` com IDs fixos.

## Funções de modelo — `model/treino_catalogo.php`

`treinoGrupoListar(bool $ativoSo = false)`, `treinoGrupoBuscar(int $id)`,
`treinoGrupoCriar(array $dados)`, `treinoGrupoAtualizar(int $id, array $dados)`,
`treinoGrupoExcluir(int $id)`;

`treinoEquipamentoListar(bool $ativoSo = false)`, `treinoEquipamentoBuscar`,
`treinoEquipamentoCriar`, `treinoEquipamentoAtualizar`, `treinoEquipamentoExcluir`;

`treinoMusculoListar(bool $ativoSo = true)`;

`treinoExercicioListar(array $filtros = [])`, `treinoExercicioBuscar(int $id)`,
`treinoExercicioCriar(array $dados)`, `treinoExercicioAtualizar(int $id, array $dados)`,
`treinoExercicioExcluir(int $id)`;

`treinoOpcoesFiltro(?int $grupoId, ?int $equipamentoId)` — usado por `acao=opcoes`.

`model/treino_rotina.php` pode consumir `treinoExercicioBuscar()` e
`treinoExercicioListar()` para validar e enriquecer a montagem da rotina.

## API — `controle/treino_catalogo.php`

| Ação | Método | Retorno / campos |
| --- | --- | --- |
| `opcoes` | GET | `grupos[]`, `equipamentos[]`, `musculos[]`, `vinculos` (`grupo_id => [equipamento_id]` / `equipamento_id => [grupo_id]`). Aceita `grupo_id` e `equipamento_id` para limitar um ao outro com base em exercícios existentes. |
| `listar` | GET | `exercicios[]` com `id`, `nome`, `grupo_nome`, `equipamento_nome`, flags (`carga`, `repeticoes`, `tempo`, `distancia`, `series`) e `musculos[]` (`codigo`, `papel`, `intensidade`). Filtros: `grupo_id`, `equipamento_id`, `com_carga` (`1`/`0`), `com_tempo` (`1`/`0`), `busca`. |
| `salvar_grupo` / `salvar_equipamento` / `salvar_exercicio` | POST | `{ok, id, mensagem}`. |
| `excluir_grupo` / `excluir_equipamento` / `excluir_exercicio` | POST | `{ok, mensagem}`. |

Campos POST de `salvar_exercicio`: `id`, `nome`, `grupo_muscular_id`,
`equipamento_id`, flags `carga`/`repeticoes`/`tempo`/`distancia`/`series`,
`usa_grupos=1`, arrays `grupos_primarios[]`, `grupos_secundarios[]` e
`intensidades[musculo_id]`. Os músculos exibidos/gravados são os vinculados aos
grupos selecionados em `tb_treino_grupo_musculo`; a API legada
(`musculos_primarios[]`/`musculos_secundarios[]`) continua aceita como fallback.
`salvar_grupo` usa `equipamentos[]` e `musculos[]`; `salvar_equipamento` usa
`grupos_musculares[]`.

## API — `controle/treino_rotina.php`

| Ação | Método | Retorno / campos |
| --- | --- | --- |
| `listar` | GET | `rotinas[]` com `id`, `nome`, `descricao`, `ativo`, `total_exercicios`. |
| `obter` | GET | `rotina`, `exercicios[]` (inclui `series[]`), `sessoes[]` e `sessao_ativa` (quando houver sessão aberta). `sessao_ativa.exercicios[]` traz `id` (ID de `tb_treino_sessao_exercicio`), `exercicio_id`, `ordem`, `observacao`, `nome` e `series[]` já copiadas da rotina, para o registro de execução usar o ID correto. |
| `salvar_rotina` | POST | `{ok, id, mensagem}`; campos `id`, `nome`, `descricao`, `exercicios[]`. |
| `excluir_rotina` | POST | `{ok, mensagem}`; `id`. Falha com 409 se houver sessões vinculadas. |
| `adicionar_exercicio` | POST | `{ok, id, mensagem}`; `rotina_id`, `exercicio_id`, `ordem`. |
| `remover_exercicio` | POST | `{ok, mensagem}`; `id` do vínculo `tb_treino_rotina_exercicio`. |
| `excluir_serie` | POST | `{ok, mensagem}`; `id` (e `rotina_exercicio_id` opcional para conferência). |
| `salvar_serie` | POST | `{ok, id, mensagem}`; `rotina_exercicio_id`, `numero`, `tipo`, `carga`, `repeticoes`, `tempo_segundos`, `distancia_m`, `descanso_segundos`. |
| `iniciar_sessao` | POST | `{ok, id, mensagem}`; `rotina_id`. |
| `registrar_serie` | POST | `{ok, id, mensagem}`; `sessao_exercicio_id`, `numero`, `tipo`, campos de execução e `concluida` (`1`/`0`). |
| `finalizar_sessao` | POST | `{ok, mensagem}`; `sessao_id`. |

O esqueleto de execução deve ser navegável mesmo sem persistência completa: a tela
mostra a rotina carregada, permite iniciar sessão e registrar séries; ajustes finos
de cronômetro/histórico ficam para a próxima iteração.

## Contrato de UI (data-attributes)

### `exercicios`

- Root: `data-module-view="exercicios"`, `data-ex-csrf`.
- Abas: `data-ex-tab="exercicios|grupos|equipamentos"` / `data-ex-panel="..."`
  (a primeira aba deve ser **Exercícios**).
- Filtros: `data-ex-filtro-grupo`, `data-ex-filtro-equipamento`,
  `data-ex-busca`, `data-ex-limpar`. Carga e tempo usam um **switch único** cada:
  `data-ex-filtro-carga="1"` e `data-ex-filtro-tempo="1"` (ligado envia `1` = com
  carga/tempo; desligado envia `0` = sem carga/tempo).
- Lista: `data-ex-lista`, `data-ex-contador`.
- Ações: `data-ex-novo`, `data-ex-editar`, `data-ex-excluir`,
  `data-ex-salvar-grupo`, `data-ex-salvar-equipamento`.
- Modais/forms: `#modalNovoExercicio` / `#formExercicio`,
  `#modalNovoGrupo` / `#formGrupo`, `#modalNovoEquipamento` / `#formEquipamento`.
- Mapa: `data-ex-body-map`, `data-ex-body-view="front|back"`,
  `data-ex-musculo-papel="primario|secundario"`.
- Músculos: `data-ex-musculos-lista`; itens agrupam pares esquerda/direita
  (`data-musculos` = IDs, `data-codigos` = códigos do body-muscles, `data-codigo` =
  código base); intensidade em `data-ex-intensidade="ID"` (os demais IDs do par usam
  inputs ocultos espelho) e itens com intensidade > 0 recebem `is-filled`.

### `minhas-rotinas`

- Root: `data-module-view="minhas-rotinas"`, `data-tr-csrf`.
- Abas: `data-tr-tab="rotinas|montagem|execucao"` / `data-tr-panel="..."`.
- Rotinas: `data-tr-rotina`, `data-tr-nova-rotina`, `data-tr-editar-rotina`,
  `data-tr-excluir-rotina`.
- Rotina modal/form: `#modalNovaRotina` / `#formRotina` com `exercicios[]`.
- Catálogo para montagem: `data-tr-filtro-grupo`, `data-tr-filtro-equipamento`,
  `data-tr-busca`, `data-tr-catalogo`, `data-tr-adicionar-exercicio`.
- Séries planejadas: `data-tr-exercicios`, `data-tr-adicionar-serie`,
  `#modalSerie` / `#formSerie`.
- Execução: `data-tr-iniciar-sessao`, `data-tr-finalizar-sessao`,
  `data-tr-sessao-exercicios`, `data-tr-registrar-serie`.
- Prévia muscular: `data-tr-body-map` (somente leitura).

## Body muscles

Biblioteca: `body-muscles@1.0.0` (Apache-2.0), distribuída localmente em
`public/assets/js/vendor/body-muscles.umd.min.js`, com `LICENSE` e `NOTICE`.
O helper `public/assets/js/treino-body-map.js` encapsula `BodyChart` e expõe
`window.TreinoBodyMap.create(container, options)` com `update(state)`,
`setView(view)` e `destroy()`.

O helper deve degradar sem quebrar a página: se `window.BodyMuscles` não existir,
as listas de checkboxes continuam utilizáveis e um aviso discreto é exibido.
