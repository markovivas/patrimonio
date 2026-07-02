# Patrimônio - Transferências

Sistema de solicitação e aprovação de transferências de bens patrimoniais para WordPress.

## Requisitos

- WordPress 5.0+
- PHP 7.0+

## Instalação

1. Copie a pasta `patrimonio` para `wp-content/plugins/`
2. Ative o plugin em **Plugins > Plugins Instalados**
3. Crie duas páginas no WordPress:
   - **Solicitar Transferência** — insira o shortcode `[patrimonio_form]`
   - **Minhas Solicitações** — insira o shortcode `[patrimonio_requests]`
4. Defina a equipe de aprovação em **Transferências > Aprovadores**

## Uso

### Solicitante

1. Acesse a página com `[patrimonio_form]`
2. Preencha os dados do patrimônio, origem e destino
3. Envie a solicitação
4. Acompanhe o status em `[patrimonio_requests]`

Os campos de origem/destino podem ser **fixados** (ícone de pin) para agilizar o preenchimento em lote.

### Aprovador

1. Acesse o menu **Transferências** no admin
2. Visualize solicitações pendentes, aprovadas ou recusadas
3. Aprove diretamente ou recuse informando um parecer
4. O solicitante recebe notificação por e-mail

### Administrador

Gerencie quem pode aprovar em **Transferências > Aprovadores** ou pelo perfil do usuário.

## Shortcodes

| Shortcode             | Descrição                        |
|-----------------------|----------------------------------|
| `[patrimonio_form]`   | Formulário de solicitação        |
| `[patrimonio_requests]` | Lista de solicitações do usuário |

## Estrutura

```
patrimonio/
├── patrimonio.php                  # Plugin principal
├── README.md
├── includes/
│   ├── locations.php               # Dados de secretarias/departamentos
│   └── class-patrimonio-plugin.php # Lógica completa do plugin
└── assets/
    ├── style.css                   # Estilos
    └── script.js                   # JavaScript
```
