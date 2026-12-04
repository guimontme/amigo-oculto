# Prompt: App "Amigo Oculto"

Você é um desenvolvedor sênior PHP. Crie, do zero, uma aplicação web chamada **Amigo Oculto** (nome usado na nossa família) para organizar sorteios de amigo oculto. Tudo deve rodar em **Docker** (`docker compose up` e pronto). Interface e textos em **português do Brasil**.

## 1. Stack e infraestrutura

- PHP 8.3 (FPM) + Nginx, MariaDB/MySQL 11 (ou PostgreSQL, a sua escolha, justificando), tudo em `docker-compose.yml`.
- Serviços: `app` (php-fpm), `web` (nginx), `db`, e opcionalmente `mailpit` para testar e-mails em desenvolvimento.
- Sem framework pesado: PHP puro bem organizado (MVC simples, front controller em `public/index.php`, PDO com prepared statements, Composer apenas se necessário). Alternativa aceitável: Slim ou Laravel, se justificar.
- Configuração via `.env` (com `.env.example`). Migrations/`schema.sql` executadas automaticamente na primeira subida.
- Front-end simples, responsivo (mobile-first, pois a família usará no celular), HTML + CSS leve (pode usar Pico.css ou Tailwind via CDN) e o mínimo de JS.
- Um `README.md` com: como subir, como criar o primeiro admin, como rodar testes, e uma explicação de privacidade do sorteio.

## 2. Papéis e regras de acesso

### Admin (mínimo 1, máximo 3 por evento)
- Cria o evento (nome, ano, data da revelação/troca, faixa de preço padrão).
- Cadastra, edita e remove **participantes** (nome, e-mail opcional, apelido).
- Define as **restrições do sorteio** (ex.: casais não podem se tirar entre si) — cada restrição é um par "A não tira B" informado pelo admin, **sem** o admin ver o resultado.
- Dispara o sorteio (botão "Realizar sorteio").
- Pode convidar/remover outros admins, respeitando o **limite máximo de 3**. Validar no back-end e no banco.
- **NUNCA pode ver quem tirou quem.** Nenhuma tela, rota, relatório, log ou export do admin pode exibir ou permitir deduzir o resultado. Ele só vê o status: "Sorteio realizado em dd/mm" e, por participante, se já visualizou o seu amigo oculto (sim/não).
- Se o admin também participa, ele é cadastrado como participante e vê **apenas o seu próprio** sorteado, como qualquer outro.
- Não existe "refazer sorteio" silencioso: refazer exige confirmação explícita, invalida o anterior e avisa que todos precisarão consultar de novo.

### Participante
- Acessa por **link pessoal com token** (enviado pelo admin/e-mail) + PIN de 4–6 dígitos escolhido no primeiro acesso. Sem senha complexa; é família.
- Vê **somente**: o seu amigo oculto sorteado (após o sorteio), a lista de desejos dele, e edita a própria lista.
- Não vê a lista de quem tirou quem, nem quem tirou ele.
- Antes do sorteio: edita o próprio perfil e a própria lista de desejos.

## 3. Lista de presentes (desejos)

Cada participante mantém sua lista, com itens contendo:
- Nome/descrição do presente.
- **Links** (zero, um ou vários) para lojas/referências.
- Observações (tamanho, cor, modelo).
- Flag **"Prefiro surpresa"** (aceita qualquer coisa dentro da faixa), que pode ser marcada no perfil inteiro ou por item.
- Prioridade (alta/média/baixa), opcional.

O amigo oculto vê a lista de quem ele tirou, com os links clicáveis (`rel="noopener noreferrer nofollow"`, `target="_blank"`) e o aviso "prefere surpresa" bem visível.

## 4. Faixa de preço

- Faixa **mínimo–máximo** (R$) definida pelo admin no evento, exibida em destaque para todos ("Valor do presente: R$ 50 a R$ 100").
- Validar `min >= 0` e `max >= min`. Formatar em BRL (`pt_BR`).
- (Opcional) Permitir que cada participante informe uma faixa preferida dentro da faixa do evento.

## 5. Sorteio — requisitos críticos

1. **Algoritmo**: gerar um ciclo/permutação válida em que ninguém tire a si mesmo nem viole as restrições. Usar `random_int()` (CSPRNG), nunca `rand()`/`shuffle()`. Se não houver solução possível, informar o admin com mensagem clara, sem revelar detalhes de pares.
2. **Atômico**: o sorteio roda em transação; ou grava tudo ou nada.
3. **Privacidade forte**: o resultado de cada participante deve ficar **criptografado** (ex.: `sodium_crypto_secretbox` ou libsodium sealed box) com chave derivada do token + PIN do próprio participante (Argon2id para derivação). Assim nem um admin com acesso ao banco, ao painel ou aos logs consegue ler o resultado. Documentar no README a limitação honesta: quem tem acesso total ao servidor e ao código ainda poderia, em tese, adulterar o app; o design apenas impede o acesso casual.
4. **Sem vazamento**: não registrar resultados em logs, e-mails de admin, mensagens de erro, nem em respostas de API. Nenhum endpoint admin consulta a tabela de resultados.
5. Se o participante esquecer o PIN, o resultado dele não é recuperável por admin; o fluxo é "refazer sorteio" completo (com aviso). Tratar isso de forma explícita na UX.

## 6. Modelo de dados (sugestão)

`events`, `admins` (com `event_id`, constraint de máximo 3 por evento), `participants` (token hash, PIN hash, e-mail, nome), `wishlist_items`, `wishlist_item_links`, `exclusions` (A não tira B), `draw_results` (apenas payload criptografado + nonce, vinculado ao participante), `audit_log` (ações administrativas sem dados sensíveis).

## 7. Segurança

- Senhas de admin com `password_hash` (Argon2id), login com proteção contra força bruta (rate limit).
- CSRF token em todos os formulários, sessões com `HttpOnly`, `Secure`, `SameSite=Lax`.
- Escapar toda saída (`htmlspecialchars`), PDO com prepared statements, validação de URLs dos links (apenas `http/https`).
- Tokens de participante com 32+ bytes aleatórios, armazenados com hash.
- Cabeçalhos de segurança no Nginx (CSP, X-Frame-Options, etc.).

## 8. Telas

Admin: login · painel do evento · participantes (CRUD) · restrições · faixa de preço · admins (máx. 3) · botão de sorteio com confirmação · status de visualização.
Participante: acesso por link → criar PIN → "Meu amigo oculto" (com a lista dele) · "Minha lista de desejos" (CRUD de itens, links, surpresa).

## 9. Qualidade

- Testes automatizados (PHPUnit) para: algoritmo de sorteio (sem auto-sorteio, respeita restrições, caso impossível), limite de 3 admins, e **teste explícito de que nenhuma rota/consulta de admin retorna resultados**.
- Seed com dados de exemplo para demonstração.
- Código comentado onde houver decisão de segurança.

## 10. Entrega

Entregue a estrutura completa de pastas, todos os arquivos, `docker-compose.yml`, `Dockerfile`, config do Nginx, schema SQL, README e instruções de execução. Ao final, rode o projeto no Docker, verifique que sobe sem erros e execute os testes. Informe qualquer decisão que tomou por conta própria.
