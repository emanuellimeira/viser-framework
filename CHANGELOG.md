# Changelog

Todas as mudanças notáveis neste projeto serão documentadas neste arquivo.

O formato é baseado em [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
e este projeto adere ao [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2025-01-28

### Adicionado
- Estrutura básica do framework com PSR-4 autoloading
- Sistema de configuração com suporte a arquivos .env
- Sistema de conexão com múltiplos bancos de dados (MySQL, PostgreSQL, SQLite, SQL Server)
- Sistema de roteamento flexível com suporte a grupos e parâmetros
- Sistema de controllers com classe base
- Sistema de middleware para segurança (CSRF, Auth, Admin)
- ORM básico com proteção contra SQL injection
- Query Builder com métodos fluentes
- Sistema de pacotes/módulos desencapsuláveis
- Interface e classe abstrata para pacotes
- Gerenciador de pacotes com dependências
- Exemplo de pacote Blog
- CLI tools para gerenciamento
- Comando para gerenciar pacotes
- Servidor de desenvolvimento integrado
- Documentação completa
- Licença MIT
- Configuração do Composer com scripts úteis

### Características Principais
- **PSR-4 Autoloading**: Carregamento automático seguindo padrões PSR
- **Multi-Database**: Suporte a múltiplos bancos de dados
- **Routing System**: Sistema de roteamento flexível
- **Middleware**: Sistema de middleware para segurança
- **ORM**: ORM básico com proteção SQL injection
- **Package System**: Sistema de pacotes modulares
- **CLI Tools**: Ferramentas de linha de comando
- **Security**: Middleware de segurança integrado

### Estrutura do Projeto
```
viser-framework/
├── config/           # Arquivos de configuração
├── database/         # Migrações e seeds
├── public/           # Ponto de entrada público
├── routes/           # Definições de rotas
├── src/              # Código fonte do framework
│   ├── Core/         # Classes principais
│   ├── Database/     # ORM e Query Builder
│   ├── Http/         # Controllers e Middleware
│   ├── Packages/     # Sistema de pacotes
│   └── Console/      # Comandos CLI
├── storage/          # Arquivos de armazenamento
└── tests/            # Testes automatizados
```

### Dependências
- PHP >= 8.1
- vlucas/phpdotenv ^5.5
- illuminate/database ^10.0
- illuminate/container ^10.0
- symfony/http-foundation ^6.0
- monolog/monolog ^3.0

### Comandos CLI Disponíveis
- `php viser serve` - Iniciar servidor de desenvolvimento
- `php viser package list` - Listar pacotes
- `php viser package create <nome>` - Criar novo pacote
- `php viser package info <nome>` - Informações do pacote
- `php viser package enable <nome>` - Habilitar pacote
- `php viser package disable <nome>` - Desabilitar pacote

### Scripts Composer
- `composer serve` - Iniciar servidor
- `composer test` - Executar testes
- `composer analyse` - Análise estática
- `composer package:list` - Listar pacotes

## [Unreleased]

### Planejado para próximas versões
- Sistema de templates/views
- Sistema de cache
- Sistema de filas
- Sistema de eventos
- Validação de formulários
- Sistema de autenticação completo
- API REST helpers
- Documentação da API
- Mais exemplos de pacotes
- Testes automatizados
- Integração contínua