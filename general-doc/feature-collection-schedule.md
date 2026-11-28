# EcoRadar: horários de atendimento e agendamento da coleta

Branch: `feature/collection-schedule`. Revisado em 28/11/2026 a partir da árvore de trabalho local, incluindo alterações ainda não commitadas em `app/` e `api/`.

## Visão geral

Há dois horários distintos no produto:

- **Expediente do prestador:** faixas de atendimento do coletor individual ou da empresa, guardadas em `collector_profile_opening_hours` ou `company_opening_hours`.
- **Agendamento solicitado:** dia da semana e horário inicial e final informados pelo solicitante ao criar uma solicitação de coleta, guardados em `collection_schedules`.

O solicitante não escolhe um prestador ao criar o pedido. Por isso, o formulário de solicitação valida dia, formato e ordem das horas, enquanto a compatibilidade com o expediente é verificada pela API no aceite por um prestador.

## Rotas e acesso

As rotas abaixo usam o prefixo `/api/v1` e, conforme `api/routes/api.php`, estão protegidas por `auth:sanctum`.

| Método e rota | Finalidade | Frontend |
| --- | --- | --- |
| `POST /onboarding/collector` | Cadastrar o perfil individual e suas faixas iniciais | `CollectorOnboardingPage.vue` |
| `POST /onboarding/company` | Cadastrar a empresa e suas faixas iniciais | `CompanyOnboardingPage.vue` |
| `GET /collector-profile` | Carregar perfil individual, incluindo `opening_hours` | `CollectorProfilePage.vue` |
| `PUT /collector-profile` | Alterar perfil e faixas do coletor | `CollectorProfilePage.vue` |
| `GET /company-profile/{companyId}` | Carregar empresa, incluindo `opening_hours` | `CompanyProfilePage.vue` |
| `PUT /company-profile/{companyId}` | Alterar empresa e faixas | `CompanyProfilePage.vue` |
| `POST /collection-requests` | Criar solicitação com dia e intervalo desejados | `CollectionCreatePage.vue` |
| `POST /collection-requests/accept` | Aceitar pedido; é o momento da verificação de expediente | `CollectionDetailPage.vue` |

As páginas Vue usam `onboardingService`, `collectorProfileService` ou a instância Axios `api`. A empresa ativa vem da seleção da conta e o ID é passado na rota de perfil. A API exige o vínculo e a autorização do prestador; a seleção no frontend não concede acesso por si só.

## Cadastro inicial do expediente

Os dois cadastros enviam `opening_hours` como lista não vazia. Cada faixa usa `opening_day` de `0` (domingo) a `6` (sábado), `scheduled_time_start` e `scheduled_time_end` em `HH:mm`, com início anterior ao fim. As Requests atuais de onboarding exigem **dias distintos** no mesmo payload. Assim, o cadastro inicial aceita uma faixa por dia; para adicionar outro período ao mesmo dia, é preciso concluir o cadastro e usar a edição do perfil.

```json
{
  "opening_hours": [
    {
      "opening_day": 1,
      "scheduled_time_start": "08:00",
      "scheduled_time_end": "18:00"
    }
  ]
}
```

O payload também inclui os dados próprios do coletor ou da empresa, como cidades e categorias. `OnboardingCollectorService` e `OnboardingCompanyService` criam as faixas em transação junto ao perfil. O frontend usa `ProviderHoursEditor.vue` e `validateOpeningHours()` para exigir os campos, impedir horários invertidos ou sobrepostos e mostrar erros por faixa. No onboarding, a validação também impede dia repetido, acompanhando as Requests da API.

## Edição de horários

`GET /collector-profile` e `GET /company-profile/{companyId}` carregam `opening_hours`. O frontend converte horários retornados como `HH:mm:ss` para `HH:mm` no input e guarda o `id` de cada faixa. O dia de uma faixa existente fica bloqueado na interface; as horas podem ser editadas. Novas faixas podem usar o mesmo dia se não se sobrepuserem às demais.

Na edição, as páginas comparam o formulário com os valores carregados e incluem `opening_hours` somente quando há inclusão, alteração ou exclusão. O contrato usado pelo frontend é:

| Ação | Item em `opening_hours` |
| --- | --- |
| Criar faixa | `{ "opening_day": 1, "scheduled_time_start": "13:00", "scheduled_time_end": "18:00" }` |
| Alterar faixa existente | `{ "opening_day_id": 42, "scheduled_time_start": "08:00", "scheduled_time_end": "12:00" }` |
| Excluir faixa existente | `{ "opening_day_id": 42, "delete": true }` |
| Remover faixa nova antes de salvar | Nenhum item enviado |

`opening_day_id` é o **ID do registro de expediente**, não o número do dia da semana. A exclusão de faixa salva é adiada até o usuário clicar em **Salvar configuração**. O frontend manda as exclusões antes das inclusões e alterações e confere as faixas na resposta da API. O backend faz exclusão lógica via relação `openingHours()`; os serviços de coletor e empresa tratam `delete: true` nas respectivas rotas `PUT`. A exclusão também pode deixar o perfil sem faixas ativas.

Os campos `cities` e `waste_categories` da edição usam listas de alterações com `city_id` ou `waste_category_id` e `delete: true|false`. No perfil da empresa, o frontend também omite campos simples sem alteração. Erros HTTP 422 são associados aos campos ou à faixa correspondente quando o índice enviado permite identificá-la; os valores do formulário permanecem disponíveis para correção.

## Solicitação de coleta e aceite

`CollectionCreatePage.vue` envia `scheduled_day`, `scheduled_time_start` e `scheduled_time_end` ao `POST /collection-requests`. `CollectionRequestStoreRequest` exige um dia válido, `HH:mm` e fim posterior ao início. O frontend valida esses campos antes do envio e compara horários normalizados em segundos; erros da API em `hours` aparecem junto à seção de agendamento, sem limpar o formulário.

No aceite, a regra pretendida é que **cada intervalo solicitado caiba por inteiro em uma única faixa de expediente do mesmo dia**. Início igual à abertura e fim igual ao fechamento são limites válidos. Duas faixas no mesmo dia não formam uma faixa contínua: com expediente 08:00–12:00 e 13:00–18:00, um pedido 11:00–14:00 deve ser recusado. Se a API retornar 422 em `hours`, `CollectionDetailPage.vue` mostra a mensagem da API.

### Pontos a conferir no backend antes de considerar o fluxo concluído

1. Em `CollectionRequestService::validateScheduleHour`, a condição observada usa `=` para `scheduled_time_start` e `scheduled_time_end`. Ela precisa comparar os limites da faixa inteira; a implementação atual não comprova os cenários de expediente descritos acima.
2. Em `CollectorProfileService::update` e `CompanyService::update`, o ramo de inclusão/alteração usa `!isset($openingHour['delete']) && !$openingHour['delete']`. Com a chave ausente, há acesso a `delete` não definido; com `delete: false` explícito, o ramo é ignorado. O frontend omite `delete` em inclusões e alterações, mas esse trecho merece correção e verificação na API.
3. As Requests de onboarding ainda aplicam `distinct` a `opening_day`. Várias faixas para o mesmo dia só são aceitas no fluxo de edição; para permitir isso já no cadastro inicial, é necessária uma alteração no backend.

## Verificação manual sugerida

1. Cadastre um coletor e uma empresa com uma faixa 08:00–18:00. Confira os horários no `GET` do respectivo perfil.
2. Na edição, altere para 08:00–12:00 e acrescente 13:00–18:00 no mesmo dia. Confirme os IDs e horários no payload e na resposta.
3. Remova uma faixa já salva. Antes de salvar, confirme que a ação só mudou o formulário; ao salvar, confira `{ "opening_day_id": ID, "delete": true }` e a ausência da faixa no próximo `GET`.
4. Tente início igual ou posterior ao fim e faixas sobrepostas; o frontend deve bloquear o envio. No cadastro inicial, tente repetir um dia; o formulário deve mostrar a restrição atual.
5. Crie uma solicitação 09:00–12:00 e outra 08:00–18:00 no mesmo dia e teste o aceite por prestador com expediente 08:00–18:00. Teste também pedido fora do expediente, dia sem expediente e pedido que cruza a pausa 12:00–13:00. Esses resultados dependem da correção da validação no backend.

Os comandos básicos do frontend são `npm run typecheck` e `npm run build` em `app/`. A API pode ser inspecionada com `php artisan route:list` em `api/`. Esta documentação é uma revisão do código; não afirma que os cenários de integração foram executados.
