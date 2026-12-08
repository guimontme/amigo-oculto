# 🎁 Amigo Oculto

App web em PHP 8.3 + MariaDB + Nginx, tudo em Docker. Especificação original em `PROMPT.md`.

## Como subir

```bash
cp .env.example .env      # troque as senhas e preencha APP_KEY (openssl rand -hex 32)
docker compose up -d --build
```

Abra http://localhost:8080 (porta em `WEB_PORT`). Na primeira vez você cai em **/setup**:
cria o evento (nome, ano, faixa de preço) e o primeiro administrador. Depois disso o /setup fica bloqueado.
Em produção use HTTPS e ajuste `APP_URL` (ele monta os links dos participantes e ativa cookie `Secure`).

Banco criado antes dessa versão: rode `db/migrations/001-recuperacao.sql` uma vez.

Para zerar tudo: `docker compose down -v`.

## Como funciona

1. **Admin** (até 3 por evento, imposto no código e por trigger no banco) cadastra participantes,
   restrições (ex.: casais) e a faixa de preço.
2. O admin cadastra uma pessoa por vez ou **em lote** e copia a **mensagem de convite** com o link pessoal.
   No primeiro acesso, pelo link, a pessoa cria uma **senha (8+ caracteres)** e monta a lista de desejos.
   Depois pode entrar pelo link ou na página inicial com **e-mail + senha**. O admin entra em `/admin`.
3. Com todos ativados, o admin faz o **sorteio**. Cada um entra com o PIN e vê só o seu amigo oculto e a lista dele.
4. O admin vê apenas o status (sorteio feito; quem já consultou). Nunca os pares.

## Privacidade do sorteio

- Cada participante tem um par de chaves X25519 gerado ao criar a senha; a chave secreta fica cifrada
  com uma chave derivada da senha (Argon2id).
- O resultado é guardado como *sealed box* para a chave pública do participante, mais uma cópia de
  recuperação cifrada com a `APP_KEY` do servidor (fora do banco). Ler `draw_results`
  no banco **não** revela nada sem a senha ou a `APP_KEY`. Nenhum código/tela de admin lê essa tabela (há teste para isso).
- **Limites honestos:** o servidor conhece os pares em memória durante o sorteio, e quem tem controle
  total do servidor/código poderia alterá-lo. Senhas fracas (ou PINs antigos de 6 dígitos) seriam quebráveis por força bruta
  offline por quem copiasse o banco. O design impede acesso casual e curiosidade de admin, não um atacante
  com acesso à máquina.
- Esqueceu a senha? O admin usa "Resetar senha": a senha é apagada, sai um link novo e o **sorteio não muda**.
  Ao criar a senha nova, a pessoa volta a ver o mesmo amigo oculto.
- Consequências do reset: quem tem a `APP_KEY` e o banco consegue ler todos os pares, e um admin que reseta
  alguém recebe o link novo e poderia criar a senha no lugar da pessoa e ver o resultado (ela perceberia,
  pois o link já teria senha). O reset fica registrado em `audit_log`.
- Tentativas erradas de senha: bloqueio de 15 min após 5; na página inicial, também 20 falhas/15 min por IP. Login de admin: 5 falhas/15 min por IP.

## Testes

```bash
docker compose exec app php tests/run.php
```

Cobrem o algoritmo (sem auto-sorteio, restrições, caso impossível), criptografia, limite de 3 admins no banco,
sorteio completo com resultados abertos pelas senhas e a regra "admin não referencia `draw_results`".
(Runner próprio, sem Composer/PHPUnit, para o projeto não depender de downloads.)

## Estrutura

`public/` front controller + assets · `src/Admin`, `src/Participant` controllers · `src/Draw` algoritmo, cripto, serviço ·
`views/` templates · `db/schema.sql` (roda na 1ª subida do banco) · `docker/` Dockerfile PHP e Nginx.
