#!/bin/sh
# Gera dois pacotes para extrair na pasta do subdomínio:
#   dist/amigooculto-hostgator.zip    instalação nova
#   dist/amigooculto-atualizacao.zip  atualização (não toca no index.php nem no .htaccess da raiz)
set -eu
cd "$(dirname "$0")/../.."
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
cp -r public src views "$tmp/"
cp -r public/assets "$tmp/assets"
cp deploy/hostgator/index.php "$tmp/index.php"
cp deploy/hostgator/htaccess "$tmp/.htaccess"
mkdir -p dist
rm -f dist/amigooculto-hostgator.zip dist/amigooculto-atualizacao.zip
(cd "$tmp" && zip -qr "$OLDPWD/dist/amigooculto-hostgator.zip" .)
(cd "$tmp" && zip -qr "$OLDPWD/dist/amigooculto-atualizacao.zip" public src views assets)
echo "Criados: dist/amigooculto-hostgator.zip e dist/amigooculto-atualizacao.zip"
