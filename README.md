# Tinti Adminify

## Download rápido

**[Baixar Tinti Adminify — ZIP instalável](https://github.com/devgustavotinti/tinti-adminify/raw/refs/heads/main/Tinti-Adminify.zip)**

O arquivo `Tinti-Adminify.zip` fica na raiz do repositório e contém a versão compilada mais recente disponível no momento da publicação.

Plugin WordPress da Tinti Marketing para personalização do painel administrativo, tela de login, organização do menu lateral e controle visual de menus por perfil.

## Repositório oficial

- Código-fonte: https://github.com/devgustavotinti/tinti-adminify
- Manifesto de atualização: https://raw.githubusercontent.com/devgustavotinti/tinti-adminify/main/update.json
- Pacotes de instalação: diretório `dist/`

O repositório é público. O plugin consulta o manifesto JSON e apresenta atualizações na tela de Plugins do WordPress. A instalação de cada atualização é manual pelo fluxo nativo do WordPress; atualizações automáticas ficam desativadas.

## Como publicar uma nova versão

1. Atualize o cabeçalho `Version` em `tinti-admin/tinti-admin.php`.
2. Atualize os identificadores de versão dos arquivos CSS/JS quando necessário.
3. Atualize `update.json` com a nova versão, URL do pacote e changelog.
4. Envie o código-fonte e o manifesto para a branch `main`.
5. O GitHub Actions gera o ZIP instalável em `dist/`, com a pasta `tinti-admin/` na raiz.
6. No WordPress, abra Plugins e clique em **Verificar atualizações** na linha do Tinti Adminify. Depois, clique em **Atualizar agora** quando a nova versão aparecer.

O manifesto é armazenado em cache por seis horas. O link **Verificar atualizações** força uma nova consulta.

## Versão 4.5.3
- Adiciona personalização opcional dos nomes de menus e submenus, mantendo os nomes originais por padrão.
- As alterações são globais e preservam slugs, permissões e URLs.
- Aumenta o contraste dos ícones da barra administrativa superior.

## Versão 4.5.2
- Corrige a cor e a opacidade dos ícones do menu lateral em formatos nativos e de plugins.
- Mantém os estados de hover e seleção na identidade visual Tinti.

## Versão 4.5.1
- Ícones padrão do menu lateral em cinza escuro (#625B6B), com hover roxo e item selecionado em lilás suave.
- Atualização dos identificadores de versão dos arquivos para evitar CSS antigo em cache.

## Versão 4.4.0
- Logo do menu lateral pode acompanhar a identidade do site.
- Rodapé administrativo com crédito Tinti Marketing e contato WhatsApp configurável, incluindo endereço do site na mensagem.

## Versão 4.3.0
- Adiciona seleção entre logo personalizada, logo configurada em Identidade do site e logo padrão do WordPress na tela de login.
- Permite remover a logo personalizada sem alterar a identidade visual pública do site.
- Move o Tinti Adminify para um item próprio no menu lateral do painel, com acesso à personalização e ao controle de menus.
- Mantém redirecionamento dos endereços antigos das configurações para as novas páginas.
- Mantém as opções e personalizações salvas das versões anteriores.

## Versão 4.2.1
- Corrige o estado azul do link com o nome/logo do site no topo do menu lateral.

## Personalização da tela de login

Na página principal do **Tinti Adminify**, a logo da tela de login pode ser:
- Uma imagem escolhida ou enviada pela biblioteca de mídia.
- A logo do site definida em **Identidade do site** no WordPress (quando o tema disponibiliza uma logo).
- A logo padrão do WordPress, usando **Remover logo**. Essa ação não altera a logo pública do site.

## Recursos de organização do menu lateral

Na tela **Tinti Adminify → Controle de menus**, administradores podem:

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
