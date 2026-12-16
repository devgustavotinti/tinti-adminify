# Tinti Adminify

Plugin WordPress da Tinti Marketing para personalização do painel administrativo, tela de login e controle visual de menus por perfil.

## Repositório público e atualizações manuais

Repositório oficial: https://github.com/devgustavotinti/tinti-adminify

O plugin consulta o manifesto público `update.json` na branch `main`. Não é necessário criar GitHub Releases nem configurar tokens.

### Como publicar uma nova versão

1. Atualize o cabeçalho `Version` em `tinti-admin/tinti-admin.php`.
2. Gere o ZIP instalável contendo somente a pasta `tinti-admin/` na raiz do arquivo.
3. Salve o ZIP em `dist/tinti-adminify-vX.Y.Z.zip`.
4. Atualize `update.json`: `version`, `download_url` e `changelog`.
5. Envie as alterações para a branch `main`.
6. No WordPress, abra Plugins e clique em “Verificar atualizações” na linha do Tinti Adminify. Depois, use “Atualizar agora”.

O WordPress verifica o manifesto a cada seis horas. O link “Verificar atualizações” força uma nova consulta. A atualização nunca é instalada automaticamente.

### Segurança e pacote

O atualizador só aceita URLs de pacotes dentro de `raw.githubusercontent.com/devgustavotinti/tinti-adminify/main/dist/`. O ZIP deve conter a pasta `tinti-admin/` na raiz para preservar o caminho do plugin instalado.

## Versão atual

- Versão: 4.1.0
- Pacote: `dist/tinti-adminify-v4.1.0.zip`
- Manifesto: `update.json`

## Requisitos

- WordPress 6.2 ou superior.
- PHP 7.4 ou superior.
- Conexão HTTPS de saída para `raw.githubusercontent.com`.
