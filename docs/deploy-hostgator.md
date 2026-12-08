# Publicando o Amigo Oculto na HostGator

Guia para hospedagem compartilhada com cPanel. A hospedagem compartilhada **não roda o Docker** do projeto,
mas o app é PHP puro (sem Composer) e deve funcionar com os ajustes abaixo.

> Este roteiro ainda **não foi testado na HostGator**. Confirme as versões e recursos no painel do seu plano.

## 1. Requisitos

- [ ] Plano de hospedagem com cPanel
- [ ] Domínio ou subdomínio, ex.: `amigooculto.seudominio.com.br` (o endereço `.lan` só funciona na rede local)
- [ ] PHP 8.3, com as extensões `pdo_mysql` e `sodium`
- [ ] Banco MySQL (o MariaDB não aparece como disponível nos planos compartilhados)
- [ ] Certificado SSL ativo

## 2. Estrutura de pastas no servidor

```
amigooculto/
├── public/        ← raiz do subdomínio (única pasta acessível pela web)
│   ├── .htaccess  ← criar (passo 6)
│   ├── index.php
│   └── assets/
├── src/
└── views/
```

**Não envie:** `.env`, `docker/`, `docker-compose.yml`, `tests/`, `docs/`, `PROMPT.md`.

O app usa caminhos a partir da raiz (`/admin`, `/assets/...`). Por isso ele precisa de um domínio ou
subdomínio próprio; em uma subpasta como `seudominio.com.br/amigo` não funciona sem alterar o código.

## 3. Criar o subdomínio

1. No cPanel, abra **Domínios** e crie o subdomínio.
2. Desmarque **Share document root**.
3. Defina a raiz do documento como `amigooculto/public`.
4. Selecione o PHP 8.3 para esse domínio e confira as extensões `pdo_mysql` e `sodium`.
5. Confirme que o SSL foi emitido para o subdomínio.

## 4. Enviar os arquivos

Pelo Gerenciador de Arquivos do cPanel (envie um `.zip` e extraia) ou por FTP/SFTP,
copie `public/`, `src/` e `views/` para `amigooculto/`.

Para gerar o `.zip` no seu computador, na pasta do projeto:

```bash
zip -r amigooculto.zip public src views
```

## 5. Criar o banco de dados

1. No cPanel, abra **Bancos de dados MySQL**.
2. Crie um banco e um usuário com senha forte.
3. Associe o usuário ao banco com **todos os privilégios**.
4. No **phpMyAdmin**, selecione o banco e importe `db/schema.sql`.

O limite de 3 administradores usa um *trigger*. Se a importação falhar na parte `CREATE TRIGGER`
por falta de permissão, peça ajuda ao suporte. Confira se todas as tabelas foram criadas.

## 6. Configurar o `.htaccess`

No Docker, a configuração vem do `.env` e os cabeçalhos de segurança vêm do Nginx.
Na HostGator, os dois ficam em `amigooculto/public/.htaccess`:

```apache
# Configuração do app (troque pelos seus dados)
SetEnv APP_URL "https://amigooculto.seudominio.com.br"
SetEnv DB_HOST "localhost"
SetEnv DB_NAME "usuario_amigo"
SetEnv DB_USER "usuario_amigo"
SetEnv DB_PASS "uma-senha-forte"
# 64 caracteres aleatórios (openssl rand -hex 32). Não troque nem perca depois do sorteio.
SetEnv APP_KEY ""

Options -Indexes
DirectoryIndex index.php

# HTTPS obrigatório e todas as rotas no index.php
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^ index.php [L]

# Cabeçalhos de segurança (equivalentes aos do Nginx)
<IfModule mod_headers.c>
  Header always set X-Frame-Options "DENY"
  Header always set X-Content-Type-Options "nosniff"
  Header always set Referrer-Policy "same-origin"
  Header always set Content-Security-Policy "default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'none'"
</IfModule>
```

O nome do banco e do usuário no cPanel costuma ter um prefixo da sua conta; copie exatamente como aparece.

`APP_URL` deve começar com `https://`: ele monta os links dos participantes e ativa o cookie seguro.

## 7. Primeiro acesso

1. Abra `https://amigooculto.seudominio.com.br/setup` **assim que publicar**: quem chegar primeiro cria o administrador.
2. Crie o evento e o administrador com uma senha nova.
3. Cadastre os participantes e envie o link pessoal de cada um.

O guia assume um banco vazio. Os links gerados no ambiente local apontam para o endereço local.

## 8. Checklist final

- [ ] A página inicial abre com HTTPS e com o estilo aplicado
- [ ] `/admin/login` funciona
- [ ] O link de um participante abre e permite criar o PIN
- [ ] O link copiado começa com o seu domínio
- [ ] `https://seudominio/.htaccess` retorna erro de acesso negado

## Problemas comuns

| Sintoma | O que verificar |
|---|---|
| Erro 500 em todas as páginas | Log de erros no cPanel; versão do PHP; sintaxe do `.htaccess` |
| "Algo deu errado" | Dados do banco no `.htaccess`; se o `schema.sql` foi importado |
| 404 em `/admin` ou `/setup` | Se o `.htaccess` está em `public/` |
| Página sem estilo | Se a raiz do subdomínio aponta para `amigooculto/public` |
| Links dos participantes errados | Valor de `APP_URL` |

## Cuidados

- Faça backup do banco pelo cPanel, principalmente depois do sorteio.
- O `.htaccess` ou o `index.php` contém a senha do banco e a `APP_KEY`: não os coloque em repositórios públicos.
- Leia a seção de privacidade do `README.md`: quem controla o servidor ainda poderia adulterar o app.

## Referências

- [Compatibilidades da HostGator](https://suporte.hostgator.com.br/hc/pt-br/articles/30811116692115-Quais-s%C3%A3o-as-compatibilidades-da-HostGator)
- [Como adicionar subdomínios na hospedagem](https://suporte.hostgator.com.br/hc/pt-br/articles/30814940779283-Como-adicionar-subdom%C3%ADnios-na-hospedagem)

## Alternativa: tudo dentro da pasta do subdomínio

Use este método se a raiz do subdomínio ficou na própria pasta dele (sem apontar para `public/`).
Ele substitui os passos 2, 4 e 6; os demais continuam valendo.

1. No seu computador, gere o pacote: `./deploy/hostgator/montar-zip.sh`
2. Envie `dist/amigooculto-hostgator.zip` para a pasta do subdomínio e extraia ali.
3. Edite o `index.php` da raiz com o endereço do site, os dados do banco e a `APP_KEY`.
4. Ative "Mostrar arquivos ocultos" e confira se o `.htaccess` foi extraído.
5. Selecione o PHP 8.3 no cPanel. Se já existia um `.htaccess` com linhas geradas pelo cPanel
   (`AddHandler ... ea-php`), mantenha essas linhas no arquivo novo.
6. Confirme que `https://seudominio/src/Db.php` retorna **403**.

```
pasta-do-subdominio/
├── .htaccess
├── index.php      ← configuração; carrega public/index.php
├── assets/
├── public/
├── src/
└── views/
```

Depois de preencher a senha no `index.php` do servidor, não o sobrescreva ao enviar uma nova versão.

## Atualizando um site já publicado

1. Faça **backup do banco** (phpMyAdmin → Exportar) e uma cópia da pasta do site.
2. No computador, gere os pacotes: `./deploy/hostgator/montar-zip.sh`
3. Envie `dist/amigooculto-atualizacao.zip` e extraia **sobrescrevendo** os arquivos:
   - se você usa o `index.php` na raiz do subdomínio: extraia na pasta do subdomínio;
   - se a raiz do subdomínio é `amigooculto/public`: extraia em `amigooculto/` (a pasta `assets/` solta pode ser apagada).
4. O pacote não altera o `index.php` da raiz nem o `.htaccess` da raiz do método alternativo.
   No método com raiz em `public/`, confira se o `public/.htaccess` continua lá (o pacote não o contém).
5. Se o banco é anterior ao reset de senha sem refazer o sorteio:
   - **antes** de extrair o pacote, rode `db/migrations/001-recuperacao.sql` no phpMyAdmin (aba SQL), uma única vez;
   - acrescente a `APP_KEY` no `index.php` da raiz (`'APP_KEY' => '...',` dentro de `$config`) ou no
     `public/.htaccess` (`SetEnv APP_KEY "..."`). Gere com `openssl rand -hex 32` e guarde uma cópia.
   - Se já havia um sorteio, cada pessoa precisa entrar com a senha uma vez para poder ser resetada depois.
6. Abra o site e confira a entrada (e-mail e senha) pela página inicial e o `/admin`.

7. **Apague o `.zip` do servidor** depois de extrair: um pacote esquecido na pasta pode ser baixado por qualquer pessoa.

Se o seu `.htaccess` é anterior a esta versão, acrescente logo abaixo de `RewriteEngine On`:

```apache
RewriteRule \.(zip|tar|gz|sql|bak|log)$ - [F,NC,L]
```
