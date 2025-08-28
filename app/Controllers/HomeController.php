<?php

namespace App\Controllers;

use Viser\Http\Request;
use Viser\Http\Response;

class HomeController extends Controller
{
    /**
     * Show the welcome page
     */
    public function index(Request $request): Response
    {
        $data = [
            'title' => 'Bem-vindo ao Viser Framework',
            'subtitle' => 'Framework PHP moderno com arquitetura MVC simplificada e views Blade',
            'version' => 'v1.0.0',
            'features' => [
                [
                    'title' => 'MVC Simplificado',
                    'description' => 'Estrutura organizada com Controllers, Models e Views'
                ],
                [
                    'title' => 'Blade Templates',
                    'description' => 'Sistema de templates poderoso e familiar'
                ],
                [
                    'title' => 'ORM Integrado',
                    'description' => 'Acesso a banco de dados simplificado e seguro'
                ],
                [
                    'title' => 'Middleware',
                    'description' => 'Sistema de middleware para autenticação e segurança'
                ]
            ],
            'message' => 'Framework configurado com sucesso! Views Blade funcionando.'
        ];

        $content = $this->view('welcome', $data);
        
        return new Response($content);
    }

    /**
     * Show about page
     */
    public function about(Request $request): Response
    {
        $data = [
            'title' => 'Sobre o Viser Framework',
            'subtitle' => 'Um framework PHP moderno e flexível',
            'version' => 'v1.0.0',
            'description' => 'O Viser Framework é um framework PHP moderno que combina simplicidade com poder, oferecendo uma arquitetura MVC limpa e ferramentas avançadas para desenvolvimento web.',
            'features' => [
                [
                    'title' => 'Arquitetura MVC',
                    'description' => 'Estrutura organizada seguindo o padrão Model-View-Controller para melhor organização do código.'
                ],
                [
                    'title' => 'Blade Templates',
                    'description' => 'Sistema de templates Blade integrado para criação de views dinâmicas e reutilizáveis.'
                ],
                [
                    'title' => 'ORM Eloquent',
                    'description' => 'Integração com Eloquent ORM para manipulação de dados de forma elegante e segura.'
                ],
                [
                    'title' => 'Sistema de Roteamento',
                    'description' => 'Roteamento flexível com suporte a grupos, middleware e parâmetros dinâmicos.'
                ],
                [
                    'title' => 'Middleware',
                    'description' => 'Sistema de middleware robusto para autenticação, autorização e processamento de requisições.'
                ],
                [
                    'title' => 'Compatibilidade Laravel',
                    'description' => 'Compatível com pacotes Laravel, permitindo reutilização de componentes existentes.'
                ]
            ],
            'technologies' => [
                'PHP 8.1+',
                'Composer',
                'Illuminate Components',
                'Symfony Components',
                'PSR Standards'
            ]
        ];

        $content = $this->view('about', $data);
        
        return new Response($content);
    }
}