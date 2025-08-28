# Viser Framework

Um framework PHP moderno e flexível com compatibilidade com pacotes Laravel.

## 🚀 Características

- **PSR-4 Autoloading** - Carregamento automático de classes seguindo padrões PSR
- **Sistema de Configuração** - Configuração flexível com arquivos .env
- **Múltiplos Bancos de Dados** - Suporte a MySQL, PostgreSQL, SQLite e SQL Server
- **Sistema de Roteamento** - Roteamento flexível com grupos e middleware
- **Middleware de Segurança** - Proteção CSRF, autenticação e autorização
- **ORM com Proteção SQL** - ORM básico com proteção contra SQL injection
- **Sistema de Pacotes** - Módulos desencapsuláveis e reutilizáveis
- **CLI Tools** - Ferramentas de linha de comando para desenvolvimento

## 📋 Requisitos

- PHP >= 8.1
- Composer
- Extensões PHP: PDO, mbstring, openssl, json

## 🛠️ Instalação

### Via Composer (Recomendado)

```bash
composer create-project viser/framework meu-projeto
cd meu-projeto
```

### Instalação Manual

```bash
git clone https://github.com/emanuellimeira/viser-framework.git meu-projeto
cd meu-projeto
composer install
```

### Configuração Inicial

1. **Configure o ambiente:**
```bash
cp .env.example .env
```

2. **Edite o arquivo .env com suas configurações:**
```env
APP_NAME="Minha Aplicação"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=meu_banco
DB_USERNAME=usuario
DB_PASSWORD=senha
```

3. **Inicie o servidor de desenvolvimento:**
```bash
composer serve
# ou
php viser serve
```

## 🎯 Início Rápido

### Criando uma Rota Simples

```php
// routes/web.php
$router->get('/hello', function() {
    return json_encode(['message' => 'Hello World!']);
});
```

### Criando um Controller

```php
// src/Http/Controllers/HomeController.php
<?php

namespace App\Http\Controllers;

use ViserFramework\Http\Controllers\Controller;

class HomeController extends Controller
{
    public function index()
    {
        return $this->json([
            'message' => 'Welcome to Viser Framework!'
        ]);
    }
}
```

### Usando o ORM

```php
// src/Models/User.php
<?php

namespace App\Models;

use ViserFramework\Database\Model;

class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = ['name', 'email', 'password'];
    protected array $hidden = ['password'];
}

// Uso
$users = User::all();
$user = User::find(1);
$user = User::create([
    'name' => 'João Silva',
    'email' => 'joao@example.com',
    'password' => password_hash('senha123', PASSWORD_DEFAULT)
]);
```

## 📦 Sistema de Pacotes

### Listando Pacotes

```bash
php viser package list
```

### Criando um Novo Pacote

```bash
php viser package create meu-pacote
```

### Exemplo de Pacote

```php
<?php

namespace App\Packages;

use Viser\Packages\AbstractPackage;

class MeuPacote extends AbstractPackage
{
    public function getName(): string
    {
        return 'meu-pacote';
    }

    public function register(): void
    {
        // Registrar serviços
        $this->app->singleton('meu.servico', function($app) {
            return new MeuServico();
        });
    }

    public function boot(): void
    {
        // Registrar rotas
        $this->registerRoutes(__DIR__ . '/routes.php');
    }
}
```

## 🛡️ Middleware

### Middleware de Autenticação

```php
// routes/web.php
$router->group('/admin', function($router) {
    $router->get('/dashboard', [AdminController::class, 'dashboard']);
})->middleware(['auth', 'admin']);
```

### Criando Middleware Personalizado

```php
<?php

namespace App\Http\Middleware;

use ViserFramework\Http\Middleware\MiddlewareInterface;

class CustomMiddleware implements MiddlewareInterface
{
    public function handle($request, $next)
    {
        // Lógica do middleware
        return $next($request);
    }
}
```

## 🗄️ Banco de Dados

### Configuração de Múltiplos Bancos

```php
// config/database.php
return [
    'default' => 'mysql',
    'connections' => [
        'mysql' => [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'database' => env('DB_DATABASE', 'forge'),
            'username' => env('DB_USERNAME', 'forge'),
            'password' => env('DB_PASSWORD', ''),
        ],
        'postgres' => [
            'driver' => 'pgsql',
            'host' => env('POSTGRES_HOST', '127.0.0.1'),
            'database' => env('POSTGRES_DATABASE', 'forge'),
            'username' => env('POSTGRES_USERNAME', 'forge'),
            'password' => env('POSTGRES_PASSWORD', ''),
        ]
    ]
];
```

### Query Builder

```php
use ViserFramework\Database\QueryBuilder;

$users = QueryBuilder::table('users')
    ->where('active', 1)
    ->where('age', '>', 18)
    ->orderBy('name')
    ->limit(10)
    ->get();
```

## 🧪 Testes

```bash
# Executar todos os testes
composer test

# Análise estática de código
composer analyse
```

## 📚 Comandos CLI

```bash
# Servidor de desenvolvimento
php viser serve [host] [port]

# Gerenciamento de pacotes
php viser package list
php viser package info <nome>
php viser package enable <nome>
php viser package disable <nome>
php viser package create <nome>

# Ajuda
php viser help
```

## 🔧 Configuração Avançada

### Configuração de Cache

```php
// config/cache.php
return [
    'default' => 'file',
    'stores' => [
        'file' => [
            'driver' => 'file',
            'path' => storage_path('cache'),
        ],
        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
        ]
    ]
];
```

### Configuração de Logs

```php
// config/logging.php
return [
    'default' => 'single',
    'channels' => [
        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/viser.log'),
            'level' => 'debug',
        ]
    ]
];
```

## 🤝 Contribuindo

1. Fork o projeto
2. Crie uma branch para sua feature (`git checkout -b feature/AmazingFeature`)
3. Commit suas mudanças (`git commit -m 'Add some AmazingFeature'`)
4. Push para a branch (`git push origin feature/AmazingFeature`)
5. Abra um Pull Request

## 📄 Licença

Este projeto está licenciado sob a Licença MIT - veja o arquivo [LICENSE](LICENSE) para detalhes.

## 🆘 Suporte

- **Documentação:** [https://docs.viserframework.com](https://docs.viserframework.com)
- **Issues:** [https://github.com/emanuellimeira/viser-framework/issues](https://github.com/emanuellimeira/viser-framework/issues)
- **Discussões:** [https://github.com/emanuellimeira/viser-framework/discussions](https://github.com/emanuellimeira/viser-framework/discussions)

## 🙏 Agradecimentos

- Inspirado no Laravel Framework
- Comunidade PHP
- Todos os contribuidores

---

**Viser Framework** - Construindo o futuro do desenvolvimento PHP 🚀