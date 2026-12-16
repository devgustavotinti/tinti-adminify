# Tinti Adminify

Plugin WordPress da Tinti Marketing para personalização do painel administrativo, tela de login, organização do menu lateral e controle visual de menus por perfil.

## Repositório oficial

- Código-fonte: https://github.com/devgustavotinti/tinti-adminify
- Manifesto de atualização: https://raw.githubusercontent.com/devgustavotinti/tinti-adminify/main/update.json
- Pacotes de instalação: diretório `dist/`

O repositório é público. O plugin consulta o manifesto JSON e apresenta atualizações na tela de Plugins do WordPress. A instalação de cada atualização é manual pelo fluxo nativo do WordPress; atualizações automáticas ficam desativadas.

## Como publicar uma nova versão

1. Atualize o cabeçalho `Version` em `tinti-admin/tinti-admin.php`.
2. Atualize os identificadores de versão dos arquivos CSS/JS quando necessário.
3. Gere um ZIP instalável contendo somente a pasta `tinti-admin/` na raiz do arquivo.
4. Salve o pacote em `dist/tinti-adminify-vX.Y.Z.zip`.
5. Atualize `update.json` com a nova versão, URL do pacote e changelog.
6. Envie o código-fonte, o ZIP e o manifesto para a branch `main`.
7. No WordPress, abra Plugins e clique em **Verificar atualizações** na linha do Tinti Adminify. Depois, clique em **Atualizar agora** quando a nova versão aparecer.

O manifesto é armazenado em cache por seis horas. O link **Verificar atualizações** força uma nova consulta.

## Versão 4.2.1
- Corrige o estado azul do link com o nome/logo do site no topo do menu lateral.

## Recursos de organização do menu lateral

Na tela **Configurações → Controle de menus**, administradores podem:

- Arrastar e soltar os menus principais para reorganizar a barra lateral.
- Reordenar os submenus de cada seção.
- Usar os controles de subir/descer como alternativa ao arraste.
- Salvar a ordem global, aplicada a todos os perfis.
- Restaurar a ordem original do WordPress.
- Continuar ocultando menus e submenus individualmente por perfil. A ordem global não substitui as regras de visibilidade.

## Estrutura

- `tinti-admin/`: código-fonte do plugin.
- `dist/`: pacotes ZIP instaláveis.
- `update.json`: manifesto público de versões.
- `CHANGELOG.md`: histórico de alterações.

## Segurança e requisitos

O atualizador aceita somente pacotes HTTPS hospedados em `raw.githubusercontent.com/devgustavotinti/tinti-adminify/main/dist/`. O ZIP deve manter a pasta `tinti-admin/` na raiz para preservar o caminho do plugin instalado.

- WordPress 6.2 ou superior.
- PHP 7.4 ou superior.
- Conexão HTTPS de saída para `raw.githubusercontent.com`.

O controle de visibilidade dos menus é visual e não substitui as permissões/capacidades do WordPress nem bloqueia, por si só, o acesso direto a URLs.
